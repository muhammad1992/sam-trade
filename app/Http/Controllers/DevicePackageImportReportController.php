<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackageImportBatch;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DevicePackageImportReportController extends Controller
{
    public function __invoke(string $importKey): StreamedResponse
    {
        Gate::authorize('viewAny', Device::class);
        $batches = DevicePackageImportBatch::query()
            ->where('import_key', $importKey)
            ->where('user_id', auth()->id())
            ->whereNotNull('result');
        abort_unless($batches->exists(), 404);

        return response()->streamDownload(function () use ($batches): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Строка (по всем листам)', 'Результат', 'Устройство', 'Прежняя коробка', 'Коробка из файла', 'Сообщение'], ';', '"', '');

            foreach ($batches->lazyById(1) as $batch) {
                foreach ($batch->result['issues'] as $issue) {
                    $status = match ($issue['status']) {
                        'moved' => 'Коробка заменена',
                        'attached' => 'Привязано к коробке',
                        default => 'Ошибка',
                    };
                    $values = [$issue['row'], $status, $issue['device'], $issue['old_box'] ?? '', $issue['new_box'], $issue['message']];
                    $values = array_map(fn ($value): string => preg_match('/^\s*[=+@\-]/u', (string) $value) ? "'".$value : (string) $value, $values);
                    fputcsv($stream, $values, ';', '"', '');
                }
            }

            fclose($stream);
        }, 'device-import-'.$importKey.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
