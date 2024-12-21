<?php

namespace Modules\Repair\Console\Commands;

use App\Enums\RolesEnum;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Filament\Resources\WarehouseResource;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource;
use Modules\Repair\Filament\Resources\DevicePartResource;
use Modules\Repair\Filament\Resources\RepairPaymentResource;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GivePermissionsToSellerRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'give-permissions-to-seller-role';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    public function handle()
    {
        $resources = [
            RepairPaymentResource::class,
            ReceiptResource::class,
            WarehouseResource::class,
            DevicePartResource::class,
        ];

        foreach ($resources as $resource) {
            $this->generateForResource($resource);
        }

        return Command::SUCCESS;
    }

    protected function generateForResource(string $resource): void
    {
        $resourceIdentifier = app(\BezhanSalleh\FilamentShield\FilamentShield::class)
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
        $role = Role::where('name', RolesEnum::SELLER->value)->first();

        $role->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
