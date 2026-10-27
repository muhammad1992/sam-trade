<?php

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Modules\Trade\Jobs\ImportDevicePackagesJob;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
});

it('lets administrators and directors open the Horizon dashboard', function (RolesEnum $role): void {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role->value, 'web'));

    $this->actingAs($user)->get('/horizon')->assertSuccessful();
})->with([RolesEnum::ADMIN, RolesEnum::DIRECTOR]);

it('denies the Horizon dashboard and its metrics to other users', function (RolesEnum $role): void {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role->value, 'web'));

    $this->actingAs($user)->get('/horizon')->assertForbidden();
    $this->get('/horizon/api/stats')->assertForbidden();
})->with([RolesEnum::OPERATOR, RolesEnum::SELLER, RolesEnum::STOREKEEPER]);

it('denies unauthenticated access to the production Horizon dashboard', function (): void {
    $this->get('/horizon')->assertForbidden();
    $this->get('/horizon/api/stats')->assertForbidden();
});

it('keeps import job supervisor and retry timeouts in the safe order', function (string $environment): void {
    $job = new ImportDevicePackagesJob('imports/devices.xlsx', 1);
    $supervisor = array_replace(
        config('horizon.defaults.supervisor-imports'),
        config('horizon.environments.'.$environment.'.supervisor-imports'),
    );

    expect($job->connection)->toBe($supervisor['connection'])
        ->and($supervisor['queue'])->toContain($job->queue)
        ->and(config('queue.connections.'.$job->connection.'.driver'))->toBe('redis')
        ->and($supervisor['timeout'])->toBeGreaterThan($job->timeout)
        ->and(config('queue.connections.'.$job->connection.'.retry_after'))->toBeGreaterThan($supervisor['timeout']);
})->with(['local', 'production']);

it('schedules Horizon metrics snapshots every five minutes', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains($event->command, 'horizon:snapshot'));

    expect($events)->toHaveCount(1)
        ->and($events->sole()->expression)->toBe('*/5 * * * *');
});
