<?php

namespace Modules\Repair\Console\Commands;

use App\Enums\RolesEnum;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GivePermissionsToDirectorRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'give-permissions-to-director-role';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign all Filament resource permissions to the Director role.';

    public function handle(): int
    {
        // Resources uchun permissions
        $resources = FilamentShield::getResources() ?? [];
        collect($resources)
            ->values()
            ->each(function (array $entity): void {
                $this->generateForResource($entity);
            });

        // Pages uchun permissions
        $pages = FilamentShield::getPages() ?? [];
        collect($pages)
            ->values()
            ->each(function (array $entity): void {
                $this->generateForPage($entity);
            });

        // Widgets uchun permissions
        $widgets = FilamentShield::getWidgets() ?? [];
        collect($widgets)
            ->values()
            ->each(function (array $entity): void {
                $this->generateForWidget($entity);
            });

        $this->info('Director roliga barcha permissions berildi.');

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

    protected function generateForPage(array $entity): void
    {
        $permissions = collect($entity['permissions'] ?? [])
            ->keys()
            ->map(function (string $permission) {
                return Utils::getPermissionModel()::firstOrCreate(
                    ['name' => $permission],
                    ['guard_name' => Utils::getFilamentAuthGuard()]
                );
            });

        $this->givePermissions($permissions);
    }

    protected function generateForWidget(array $entity): void
    {
        $permissions = collect($entity['permissions'] ?? [])
            ->keys()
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
        $role = Role::where('name', RolesEnum::DIRECTOR->value)->first();
        if ($role === null) {
            return;
        }

        $role->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
