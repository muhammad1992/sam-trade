<?php

namespace Modules\Repair\Actions;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\Service;

class FixRepairUsedServices
{
    use AsAction;

    public function handle()
    {
        $analyseService = Service::whereNull('type_id')->orderBy('id')->first();

        Repair::whereNotNull('repaired_at')->get()
            ->each(function (Repair $repair) use ($analyseService) {
                $repair->usedServices()->firstOrCreate(['service_id' => $analyseService->id], [
                    'price' => $analyseService->price,
                    'amount' => 1,
                ]);
            });
    }

    public string $commandSignature = 'repair:fix-repair-used-services';

    public string $commandDescription = 'Fix repair used services';

    public function asCommand(Command $command)
    {
        $this->handle();

        $command->info('Repair used services has been fixed successfully.');
    }
}
