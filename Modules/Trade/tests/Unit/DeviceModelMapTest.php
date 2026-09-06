<?php

use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Services\DeviceModelResolver;

it('detects the standard model and phase from each model key', function (string $barcode, string $phase, int $modelId) {
    $resolver = new DeviceModelResolver;

    expect($resolver->detectPhase($barcode))->toBe($phase)
        ->and($resolver->detectModelId($barcode))->toBe($modelId);
})->with([
    '1 phase PLC' => ['021250000001', '1', 1],
    '1 phase RF' => ['021258000001', '1', 42],
    '1 phase GPRS' => ['021259000001', '1', 36],
    '3 phase 80A PLC' => ['023250000001', '3', 11],
    '3 phase 80A RF' => ['023258000001', '3', 45],
    '3 phase 80A GPRS' => ['023259000001', '3', 44],
    '3 phase 5A PLC' => ['024250000001', '4', 39],
    '3 phase 5A RF' => ['024258000001', '4', 20],
    '3 phase 5A GPRS' => ['024259000001', '4', 40],
]);

it('resolves the modified model for model keys with two variants', function (string $barcode, ModuleTypeEnum $module, int $modelId) {
    expect((new DeviceModelResolver)->resolveModifiedModelId($barcode, $module))->toBe($modelId);
})->with([
    '1 phase PLC' => ['021259000001', ModuleTypeEnum::PLC, 41],
    '3 phase 80A PLC' => ['023259000001', ModuleTypeEnum::PLC, 46],
    '3 phase 5A RF' => ['024259000001', ModuleTypeEnum::RF, 43],
]);

it('uses the standard model as the modified model when a key has one variant', function (string $barcode, ModuleTypeEnum $module, int $modelId) {
    expect((new DeviceModelResolver)->resolveModifiedModelId($barcode, $module))->toBe($modelId);
})->with([
    '1 phase RF' => ['021250000001', ModuleTypeEnum::RF, 42],
    '1 phase GPRS' => ['021250000001', ModuleTypeEnum::GPRS, 36],
    '3 phase 80A RF' => ['023250000001', ModuleTypeEnum::RF, 45],
    '3 phase 80A GPRS' => ['023250000001', ModuleTypeEnum::GPRS, 44],
    '3 phase 5A PLC' => ['024258000001', ModuleTypeEnum::PLC, 39],
    '3 phase 5A GPRS' => ['024258000001', ModuleTypeEnum::GPRS, 40],
]);

it('detects an AJ-102 concentrator as its standard model', function () {
    $resolver = new DeviceModelResolver;

    expect($resolver->detectPhase('029250000001'))->toBe('9')
        ->and($resolver->detectModelId('029250000001'))->toBe(2)
        ->and($resolver->resolveModifiedModelId('029250000001', ModuleTypeEnum::PLC))->toBeNull();
});

it('rejects barcodes without a supported structure', function (string $barcode) {
    $resolver = new DeviceModelResolver;

    expect($resolver->detectPhase($barcode))->toBeNull()
        ->and($resolver->detectModelId($barcode))->toBeNull()
        ->and($resolver->resolveModifiedModelId($barcode, ModuleTypeEnum::PLC))->toBeNull();
})->with([
    'wrong prefix' => ['991250000001'],
    'short barcode' => ['02125'],
]);

it('resolves the module from standard and modified models', function (int $modelId, ?ModuleTypeEnum $module) {
    expect((new DeviceModelResolver)->moduleOfModel($modelId))->toBe($module);
})->with([
    'standard 1 phase PLC' => [1, ModuleTypeEnum::PLC],
    'modified 1 phase PLC' => [41, ModuleTypeEnum::PLC],
    'standard 1 phase RF' => [42, ModuleTypeEnum::RF],
    'standard 1 phase GPRS' => [36, ModuleTypeEnum::GPRS],
    'standard 3 phase PLC' => [11, ModuleTypeEnum::PLC],
    'modified 3 phase PLC' => [46, ModuleTypeEnum::PLC],
    'standard 3 phase RF' => [45, ModuleTypeEnum::RF],
    'standard 3 phase GPRS' => [44, ModuleTypeEnum::GPRS],
    'standard 5A PLC' => [39, ModuleTypeEnum::PLC],
    'standard 5A RF' => [20, ModuleTypeEnum::RF],
    'modified 5A RF' => [43, ModuleTypeEnum::RF],
    'standard 5A GPRS' => [40, ModuleTypeEnum::GPRS],
    'concentrator' => [2, null],
    'unknown model' => [999, null],
]);

it('provides module labels and resolves modules from their names', function (ModuleTypeEnum $module, string $name) {
    expect($module->label())->toBe($name)
        ->and(ModuleTypeEnum::fromName($name))->toBe($module);
})->with([
    'PLC' => [ModuleTypeEnum::PLC, 'PLC'],
    'RF' => [ModuleTypeEnum::RF, 'RF'],
    'GPRS' => [ModuleTypeEnum::GPRS, 'GPRS'],
]);
