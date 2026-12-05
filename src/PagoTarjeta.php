<?php

require_once __DIR__ . '/MetodoPago.php';

class PagoTarjeta implements MetodoPago
{
    public function getNombre(): string
    {
        return 'Tarjeta';
    }

    public function calcularAjuste(float $montoBase): float
    {
        return round($montoBase * 0.05, 2);
    }

    public function calcularMontoFinal(float $montoBase): float
    {
        return round($montoBase + $this->calcularAjuste($montoBase), 2);
    }
}
