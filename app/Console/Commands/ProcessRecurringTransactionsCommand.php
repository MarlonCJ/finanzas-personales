<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RecurringTransactionService;
use Illuminate\Console\Command;

class ProcessRecurringTransactionsCommand extends Command
{
    protected $signature = 'finance:process-recurring';

    protected $description = 'Procesa los pagos e ingresos recurrentes automáticos vencidos hasta hoy.';

    public function handle(RecurringTransactionService $service): int
    {
        $count = $service->processDue();

        $this->info("Movimientos recurrentes procesados: {$count}");

        return self::SUCCESS;
    }
}
