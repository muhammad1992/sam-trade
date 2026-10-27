<?php

namespace Modules\Trade\Import;

use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DevicePackageImportBatch;
use Modules\Trade\Models\Good;
use Modules\Trade\Services\DeviceModelResolver;
use Modules\Trade\Services\DeviceStatusService;

class DevicePackageImport implements ToCollection, WithChunkReading
{
    private ?string $importKey = null;

    private int $batchNumber = 0;

    private int $rowNumber = 0;

    /** @var array{processed: int, moved: int, attached: int, failed: int, skipped: int, messages: list<string>} */
    private array $summary = ['processed' => 0, 'moved' => 0, 'attached' => 0, 'failed' => 0, 'skipped' => 0, 'messages' => []];

    public function __construct(
        private readonly DeviceModelResolver $deviceModelResolver,
        private readonly DeviceStatusService $statuses,
        private readonly DevicePackageSpreadsheet $spreadsheet,
    ) {}

    /** @return array{processed: int, moved: int, attached: int, failed: int, skipped: int, messages: list<string>} */
    public function import(string $filePath, ?string $importKey = null): array
    {
        $this->importKey = $importKey ?? hash('sha256', (string) Str::uuid());
        $this->batchNumber = 0;
        $this->rowNumber = 0;
        $this->summary = ['processed' => 0, 'moved' => 0, 'attached' => 0, 'failed' => 0, 'skipped' => 0, 'messages' => []];

        if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'xls') {
            Excel::import($this, $filePath);
        } else {
            $rows = [];

            foreach ($this->spreadsheet->rows($filePath) as $row) {
                $rows[] = $row;

                if (count($rows) === $this->chunkSize()) {
                    $this->collection(collect($rows));
                    $rows = [];
                }
            }

            if ($rows !== []) {
                $this->collection(collect($rows));
            }
        }

        return $this->summary;
    }

    public function collection(Collection $collection): void
    {
        $this->importKey ??= hash('sha256', (string) Str::uuid());
        $batchNumber = ++$this->batchNumber;
        $firstRow = $this->rowNumber + 1;
        $this->rowNumber += $collection->count();
        $connection = (new Device)->getConnection();

        $result = $connection->transaction(function () use ($collection, $batchNumber, $firstRow, $connection): array {
            $batch = DevicePackageImportBatch::query()->firstOrCreate([
                'import_key' => $this->importKey,
                'batch_number' => $batchNumber,
            ], ['user_id' => auth()->id()]);
            $batch = DevicePackageImportBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($batch->result !== null) {
                return $batch->result;
            }

            $result = ['processed' => 0, 'moved' => 0, 'attached' => 0, 'failed' => 0, 'skipped' => 0, 'issues' => []];

            foreach ($collection->values() as $offset => $row) {
                $row = $row instanceof Collection ? $row->all() : $row;
                $number = $firstRow + $offset;

                try {
                    $outcome = $connection->transaction(fn (): array => $this->importRow($row, $number));
                    $result[$outcome['status']]++;

                    if ($outcome['status'] === 'moved' || $outcome['status'] === 'attached') {
                        $result['processed']++;
                        $result['issues'][] = $outcome;
                    }
                } catch (ValidationException $exception) {
                    $result['failed']++;
                    $result['issues'][] = $this->rowError($row, $number, implode(' ', $exception->validator->errors()->all()));
                } catch (QueryException $exception) {
                    $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

                    if (! str_starts_with($sqlState, '22') && ! str_starts_with($sqlState, '23')) {
                        throw $exception;
                    }

                    $result['failed']++;
                    $result['issues'][] = $this->rowError($row, $number, 'Данные строки нарушают ограничения базы данных ('.$sqlState.').');
                }
            }

            $batch->update(['result' => $result]);

            return $result;
        });

        foreach (['processed', 'moved', 'attached', 'failed', 'skipped'] as $counter) {
            $this->summary[$counter] += $result[$counter];
        }

        foreach ($result['issues'] as $issue) {
            if (count($this->summary['messages']) === 5) {
                break;
            }

            if ($issue['status'] !== 'attached') {
                $this->summary['messages'][] = 'Строка '.$issue['row'].': '.$issue['message'];
            }
        }
    }

    /** @param array<int, mixed> $row */
    private function importRow(array $row, int $number): array
    {
        foreach ([0, 2, 3] as $column) {
            if (isset($row[$column]) && ! is_scalar($row[$column])) {
                throw ValidationException::withMessages(['file' => 'Контейнер и штрих-коды должны содержать текст или число.']);
            }
        }

        $containerNumber = trim((string) ($row[0] ?? ''));
        $deviceBarcode = trim((string) ($row[2] ?? ''));
        $boxBarcode = trim((string) ($row[3] ?? ''));

        if (collect($row)->every(fn ($value): bool => $value === null || (is_scalar($value) && trim((string) $value) === ''))
            || in_array(mb_strtolower($deviceBarcode), ['штрих-код устройства', 'штрихкод устройства', 'device barcode', 'esn'], true)) {
            return ['status' => 'skipped'];
        }

        if ($deviceBarcode === '' || $boxBarcode === '') {
            throw ValidationException::withMessages(['file' => 'Не указан штрих-код устройства или коробки.']);
        }

        $device = Device::query()->where('barcode', $deviceBarcode)->lockForUpdate()->first();
        $modelId = $device?->model_id ?? $this->deviceModelResolver->detectModelId($deviceBarcode);

        if ($modelId === null || ! Good::query()->whereKey($modelId)->exists()) {
            throw ValidationException::withMessages(['file' => "Не удалось определить товар устройства {$deviceBarcode}."]);
        }

        $package = DevicePackage::query()->firstOrCreate(['barcode' => $boxBarcode], [
            'model_id' => $modelId,
            'container_number' => $containerNumber ?: null,
        ]);
        $package = DevicePackage::query()->lockForUpdate()->findOrFail($package->id);

        if ((int) $package->model_id !== (int) $modelId) {
            throw ValidationException::withMessages(['file' => "Устройство {$deviceBarcode} относится к другому товару, чем коробка {$boxBarcode}."]);
        }

        if ($containerNumber !== '' && $package->container_number !== $containerNumber) {
            $package->update(['container_number' => $containerNumber]);
        }

        $device = $this->statuses->register($deviceBarcode, $modelId);

        if ((int) $device->device_package_id === (int) $package->id) {
            return ['status' => 'processed'];
        }

        $oldBox = $device->package?->barcode;
        $this->statuses->moveToPackage($device, $package->id, 'import:'.$this->importKey.':'.$number);

        return [
            'status' => $oldBox === null ? 'attached' : 'moved',
            'row' => $number,
            'device' => $deviceBarcode,
            'old_box' => $oldBox,
            'new_box' => $boxBarcode,
            'message' => $oldBox === null
                ? "Устройство {$deviceBarcode}: привязано к коробке {$boxBarcode}."
                : "Устройство {$deviceBarcode}: коробка {$oldBox} заменена на {$boxBarcode}.",
        ];
    }

    /** @param array<int, mixed> $row */
    private function rowError(array $row, int $number, string $message): array
    {
        return [
            'status' => 'error',
            'row' => $number,
            'device' => $this->reportValue($row[2] ?? null),
            'old_box' => null,
            'new_box' => $this->reportValue($row[3] ?? null),
            'message' => $message,
        ];
    }

    private function reportValue(mixed $value): string
    {
        if ($value === null || is_scalar($value)) {
            return trim((string) $value);
        }

        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : '[неверный формат]';
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
