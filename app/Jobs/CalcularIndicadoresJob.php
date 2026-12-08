<?php

namespace App\Jobs;

use App\Services\IndicadorService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CalcularIndicadoresJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public function handle(IndicadorService $indicadorService): void
    {
        $indicadorService->recalcularSnapshots();
        $indicadorService->incrementarVersionCache();
    }
}
