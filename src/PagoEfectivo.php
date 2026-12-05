<?php

require_once __DIR__ . '/MetodoPago.php';

class PagoEfectivo implements MetodoPago
{
    public function getNombre(): string
    {
        return 'Efectivo';
    }

    public function calcularAjuste(float $montoBase): float
    {
        return round($montoBase * -0.03, 2);
    }

    public function calcularMontoFinal(float $montoBase): float
    {
        return round($montoBase + $this->calcularAjuste($montoBase), 2);
    }
}
