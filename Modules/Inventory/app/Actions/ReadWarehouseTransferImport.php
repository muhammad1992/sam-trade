<?php

namespace Modules\Inventory\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Good;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Reads warehouse transfer lines (product and quantity) from an Excel or CSV sheet.
 *
 * Without a header row the first column is the product (name or ID) and the second one is the quantity.
 * A first row naming both the "Товар" and "Количество" columns is treated as a header and locates them.
 */
class ReadWarehouseTransferImport
{
    use AsAction;

    public const MAX_ROWS = 500;

    private const PRODUCT_HEADERS = ['товар', 'наименование', 'название', 'модель'];

    private const AMOUNT_HEADERS = ['количество', 'кол-во', 'кол.'];

    /**
     * @return array{rows: list<array{item_id: int, amount: int}>, skipped: list<string>}
     */
    public function handle(string $path): array
    {
        $sheetRows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false);
        [$productColumn, $amountColumn, $firstDataRow] = $this->detectColumns($sheetRows[0] ?? []);

        $goods = Good::query()->get(['id', 'name']);
        $goodIdsByName = $goods->mapWithKeys(fn (Good $good): array => [$this->normalize($good->name) => $good->id]);
        $goodIds = $goods->pluck('id')->flip();

        $rows = [];
        $skipped = [];
        $dataRows = array_slice($sheetRows, $firstDataRow, null, true);

        foreach (array_slice($dataRows, 0, self::MAX_ROWS, true) as $index => $cells) {
            $product = trim((string) ($cells[$productColumn] ?? ''));
            $amount = $cells[$amountColumn] ?? null;
            $line = $index + 1;

            if ($product === '' && blank($amount)) {
                continue;
            }

            $goodId = $this->findGoodId($product, $goodIdsByName, $goodIds);

            if ($goodId === null) {
                $skipped[] = "Строка {$line}: товар «{$product}» не найден";

                continue;
            }

            if (! $this->isPositiveInteger($amount)) {
                $skipped[] = "Строка {$line}: некорректное количество для «{$product}»";

                continue;
            }

            $rows[] = ['item_id' => $goodId, 'amount' => (int) $amount];
        }

        if (count($dataRows) > self::MAX_ROWS) {
            $skipped[] = 'Загружены только первые '.self::MAX_ROWS.' строк файла';
        }

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /**
     * @param  array<int, mixed>  $firstRow
     * @return array{int, int, int} product column, amount column and the first data row index
     */
    private function detectColumns(array $firstRow): array
    {
        $productColumn = null;
        $amountColumn = null;

        foreach ($firstRow as $column => $value) {
            $title = $this->normalize((string) $value);

            if ($productColumn === null && Str::contains($title, self::PRODUCT_HEADERS)) {
                $productColumn = $column;
            } elseif ($amountColumn === null && Str::contains($title, self::AMOUNT_HEADERS)) {
                $amountColumn = $column;
            }
        }

        if ($productColumn === null || $amountColumn === null) {
            return [0, 1, 0];
        }

        return [$productColumn, $amountColumn, 1];
    }

    /**
     * @param  Collection<string, int>  $goodIdsByName
     * @param  Collection<int, int>  $goodIds
     */
    private function findGoodId(string $product, Collection $goodIdsByName, Collection $goodIds): ?int
    {
        if ($product === '') {
            return null;
        }

        $goodId = $goodIdsByName->get($this->normalize($product));

        if ($goodId === null && ctype_digit($product) && $goodIds->has((int) $product)) {
            return (int) $product;
        }

        return $goodId;
    }

    private function isPositiveInteger(mixed $amount): bool
    {
        return is_numeric($amount) && (float) $amount >= 1 && floor((float) $amount) === (float) $amount;
    }

    private function normalize(string $value): string
    {
        return Str::lower(Str::squish($value));
    }
}
