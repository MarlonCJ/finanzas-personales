<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PaymentCommitmentService;
use Illuminate\Console\Command;

class ProcessPaymentCommitmentsCommand extends Command
{
    protected $signature = 'fynanzia:process-commitments';

    protected $description = 'Ejecuta automáticamente los pagos de compromisos vencidos o programados para hoy.';

    public function handle(PaymentCommitmentService $service): int
    {
        $executed = $service->processAllUsersDueCommitments();
        $this->info("Fynanzia: se procesaron {$executed} pago(s) automático(s) de compromisos.");

        return self::SUCCESS;
    }
}
