<?php

namespace Modules\Trade\Services;

use Modules\Trade\Enums\ModuleTypeEnum;

class DeviceModelResolver
{
    /** @var array<string, list<int>> "{faza}_{modul}" => [Стандарт, Модифицированный?] */
    private const array MODEL_MAP = [
        '1_0' => [1, 41],  // 1-fazali PLC: 12 va 10 dona/korobka
        '1_8' => [42],     // 1-fazali RF
        '1_9' => [36],     // 1-fazali GPRS
        '3_0' => [11, 46], // 3-fazali 80A PLC: 6 va 5 dona/korobka
        '3_8' => [45],     // 3-fazali 80A RF
        '3_9' => [44],     // 3-fazali 80A GPRS
        '4_0' => [39],     // 3-fazali 5A PLC
        '4_8' => [20, 43], // 3-fazali 5A RF: 6 va 5 dona/korobka
        '4_9' => [40],     // 3-fazali 5A GPRS
    ];

    private const int CONCENTRATOR_MODEL_ID = 2;

    /** @return list<int> */
    public function deviceModelIds(): array
    {
        return array_values(array_unique([
            ...array_merge(...array_values(self::MODEL_MAP)),
            self::CONCENTRATOR_MODEL_ID,
        ]));
    }

    /**
     * Barcode bo'yicha Стандарт Товар identifikatorini aniqlaydi.
     *
     * Barcode tuzilishi (02XYYZ......):
     * [0-1] "02" - doimiy prefix
     * [2] X - faza/amper turi: 1=1-fazali, 3=3-fazali 80A, 4=3-fazali 5A, 9=AJ-102 Концентратор
     * [3-4] YY - ishlab chiqarilgan yil (25=2025, 26=2026)
     * [5] Z - modul turi: 0=PLC, 8=RF, 9=GPRS
     */
    public function detectModelId(string $barcode): ?int
    {
        $phase = $this->detectPhase($barcode);

        if ($phase === null) {
            return null;
        }

        if ($phase === '9') {
            return self::CONCENTRATOR_MODEL_ID;
        }

        return self::MODEL_MAP[$phase.'_'.$barcode[5]][0] ?? null;
    }

    public function detectPhase(string $barcode): ?string
    {
        if (strlen($barcode) < 6 || ! str_starts_with($barcode, '02')) {
            return null;
        }

        return $barcode[2];
    }

    public function resolveModifiedModelId(string $barcode, ModuleTypeEnum $module): ?int
    {
        $phase = $this->detectPhase($barcode);

        if ($phase === null) {
            return null;
        }

        $models = self::MODEL_MAP[$phase.'_'.$module->value] ?? [];

        return $models[1] ?? $models[0] ?? null;
    }

    public function moduleOfModel(int $modelId): ?ModuleTypeEnum
    {
        foreach (self::MODEL_MAP as $key => $models) {
            if (! in_array($modelId, $models, true)) {
                continue;
            }

            return ModuleTypeEnum::tryFrom(substr($key, -1));
        }

        return null;
    }
}
