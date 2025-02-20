<?php

namespace Modules\Repair\Actions;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Repair\Models\Repair;

class CalculateRepairsPayment
{
    use AsAction;

    public function handle($repair_id = null)
    {
        $query = Repair::query();
        if ($repair_id) {
            $query->where('id', $repair_id);
        }
        $query->get()->each(function (Repair $repair) {
            $repair->calculatePayment();
        });
    }

    public string $commandSignature = 'repair:calculate-repairs-payment {repair_id?}';

    public string $commandDescription = 'Calculate Repairs payment';

    public function asCommand(Command $command)
    {
        $this->handle($command->argument('repair_id') ?? null);

        $command->info('Repairs payment has been calculated successfully.');
    }
}
