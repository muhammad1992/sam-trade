<?php

namespace Modules\Repair\Console\Commands;

use App\Enums\RolesEnum;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GivePermissionsToStorekeeperRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'give-permissions-to-storekeeper-role';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign selected Filament resource permissions to the Storekeeper role.';

    public function handle(): int
    {
        $resources = FilamentShield::getResources() ?? [];

        collect($resources)
            ->values()
            ->each(function (array $entity): void {
                // In v4 the entity contains 'model' (e.g. Contract, Device, DeviceModel)
                if (in_array($entity['model'] ?? '', ['Order', 'Receipt'], true)) {
                    $this->generateForResource($entity);
                }
            });

        return Command::SUCCESS;
    }

    protected function generateForResource(array $entity): void
    {
        $resourceFqcn = $entity['resourceFqcn'] ?? null;
        if ($resourceFqcn === null) {
            return;
        }

        $permissions = collect(FilamentShield::getResourcePermissions($resourceFqcn) ?? [])
            ->map(function (string $permission) {
                return Utils::getPermissionModel()::firstOrCreate(
                    ['name' => $permission],
                    ['guard_name' => Utils::getFilamentAuthGuard()]
                );
            });

        $this->givePermissions($permissions);
    }

    protected function givePermissions(string|array|Collection $permissions): void
    {
        $role = Role::where('name', RolesEnum::STOREKEEPER->value)->first();
        if ($role === null) {
            return;
        }

        $role->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
