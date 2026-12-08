<?php

use App\Services\CodigoSolicitudService;

it('genera códigos correlativos SOL-AAAA-0001 y reinicia la secuencia cada año', function () {
    $service = app(CodigoSolicitudService::class);

    $this->travelTo(now()->setYear(2026)->setMonth(6)->setDay(15));
    expect($service->generar())->toBe('SOL-2026-0001');
    expect($service->generar())->toBe('SOL-2026-0002');
    expect($service->generar())->toBe('SOL-2026-0003');

    $this->travelTo(now()->setYear(2027)->setMonth(1)->setDay(2));
    expect($service->generar())->toBe('SOL-2027-0001');
    expect($service->generar())->toBe('SOL-2027-0002');
});
