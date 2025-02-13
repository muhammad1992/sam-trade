<?php

namespace Modules\Repair\Actions;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Repair\Models\Repair;

class CalculateRepairsPayment
{
    use AsAction;

    public function handle()
    {
        Repair::all()->each(function (Repair $repair) {
            $repair->calculatePayment();
        });
    }

    public string $commandSignature = 'repair:calculate-repairs-payment';

    public string $commandDescription = 'Calculate Repairs payment';

    public function asCommand(Command $command)
    {
        $this->handle();

        $command->info('Repairs payment has been calculated successfully.');
    }
}
