<?php

namespace App\Console\Commands;

use App\Services\AlertasService;
use Illuminate\Console\Command;

class EvaluarEstancamientoCommand extends Command
{
    protected $signature = 'angelas:evaluar-estancamiento';
    protected $description = 'CU-015 / FRQ-82: Evalúa diariamente productos con stock y >= 7 días sin ventas';

    public function handle(AlertasService $alertas): int
    {
        $total = $alertas->evaluarEstancamientoDiario();
        $this->info("Evaluación de estancamiento completada. Nuevas alertas: {$total}");
        return self::SUCCESS;
    }
}
