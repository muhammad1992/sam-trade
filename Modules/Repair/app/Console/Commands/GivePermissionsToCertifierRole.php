<?php

namespace Modules\Repair\Console\Commands;

use BezhanSalleh\FilamentShield\FilamentShield;
use App\Enums\RolesEnum;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GivePermissionsToCertifierRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'give-permissions-to-certifier-role';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    public function handle()
    {
        $resources = [
            CertificateMustBeRemontResource::class,
            CertificateDoneRemontResource::class,
        ];

        foreach ($resources as $resource) {
            $this->generateForResource($resource);
        }

        return Command::SUCCESS;
    }

    protected function generateForResource(string $resource): void
    {
        $resourceIdentifier = app(FilamentShield::class)
            ->getPermissionIdentifier($resource);

        $permissionPrefixes = Utils::getResourcePermissionPrefixes($resource);

        $permissions = collect();

        if (Utils::isResourceEntityEnabled()) {

            collect($permissionPrefixes)
                ->each(function ($prefix) use ($permissions, $resourceIdentifier) {
                    $permissions->push(Utils::getPermissionModel()::firstOrCreate(
                        ['name' => $prefix . '_' . $resourceIdentifier],
                        ['guard_name' => Utils::getFilamentAuthGuard()]
                    ));
                });

            $this->givePermissions($permissions);
        }
    }

    protected function givePermissions(string|array|Collection $permissions): void
    {
        $role = Role::where('name', RolesEnum::CERTIFIER->value)->first();

        $role->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
