<?php

namespace Modules\Mobile\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use stdClass;

class CatalogService
{
    public const OVERLAP = 10;

    /** @param array{since?: ?string, after_id?: int|string, limit?: int|string} $parameters
     * @return array{server_time: string, next_after_id: ?int, items: list<array<string, int|string|null>>}
     */
    public function packages(array $parameters): array
    {
        $serverTime = now()->toIso8601String();

        return $this->page(DevicePackage::query()->toBase(), ['id', 'barcode', 'model_id'], $parameters, $serverTime,
            fn (stdClass $row): array => ['id' => (int) $row->id, 'barcode' => $row->barcode, 'model_id' => (int) $row->model_id]);
    }

    /** @param array{since?: ?string, after_id?: int|string, limit?: int|string} $parameters
     * @return array{server_time: string, next_after_id: ?int, items: list<array<string, int|string|null>>}
     */
    public function devices(array $parameters): array
    {
        $serverTime = now()->toIso8601String();

        return $this->page(Device::query()->toBase(), ['id', 'barcode', 'model_id', 'status', 'device_package_id'], $parameters, $serverTime,
            fn (stdClass $row): array => [
                'id' => (int) $row->id,
                'barcode' => $row->barcode,
                'model_id' => (int) $row->model_id,
                'status' => (int) $row->status,
                'package_id' => $row->device_package_id === null ? null : (int) $row->device_package_id,
            ]);
    }

    /**
     * @param  list<string>  $columns
     * @param  array{since?: ?string, after_id?: int|string, limit?: int|string}  $parameters
     * @param  callable(stdClass): array<string, int|string|null>  $map
     * @return array{server_time: string, next_after_id: ?int, items: list<array<string, int|string|null>>}
     */
    private function page(Builder $query, array $columns, array $parameters, string $serverTime, callable $map): array
    {
        $limit = (int) ($parameters['limit'] ?? 5000);
        if (isset($parameters['since'])) {
            $since = CarbonImmutable::parse($parameters['since'])
                ->setTimezone(config('app.timezone'))->subMinutes(self::OVERLAP);
            $query->where('updated_at', '>=', $since);
        }
        $rows = $query->select($columns)->where('id', '>', (int) ($parameters['after_id'] ?? 0))
            ->orderBy('id')->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $items = $rows->take($limit)->map($map)->values()->all();

        return [
            'server_time' => $serverTime,
            'next_after_id' => $hasMore ? $items[array_key_last($items)]['id'] : null,
            'items' => $items,
        ];
    }
}
