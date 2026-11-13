<?php

use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\Gate;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Policies\DeviceReturnPolicy;
use Modules\Trade\Policies\StockConfirmationPolicy;
use Tests\TestCase;

uses(TestCase::class);

it('discovers committed trade policies without running a generator', function (string $model, string $policy) {
    expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
})->with([
    [DeviceReturn::class, DeviceReturnPolicy::class],
    [StockConfirmation::class, StockConfirmationPolicy::class],
]);

it('checks the matching permission for every generated policy action', function (string $model, string $policy, bool $allowed) {
    $user = Mockery::mock(AuthUser::class);
    $record = new $model;
    $instance = new $policy;

    foreach (['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'forceDeleteAny', 'restoreAny', 'replicate', 'reorder'] as $action) {
        $user->shouldReceive('can')->once()->with(ucfirst($action).':'.class_basename($model))->andReturn($allowed);

        $arguments = in_array($action, ['viewAny', 'create', 'forceDeleteAny', 'restoreAny', 'reorder'], true)
            ? [$user]
            : [$user, $record];

        expect($instance->{$action}(...$arguments))->toBe($allowed);
    }
})->with([
    [DeviceReturn::class, DeviceReturnPolicy::class],
    [StockConfirmation::class, StockConfirmationPolicy::class],
])->with([true, false]);
