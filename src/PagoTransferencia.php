<?php

require_once __DIR__ . '/MetodoPago.php';

class PagoTransferencia implements MetodoPago
{
    public function getNombre(): string
    {
        return 'Transferencia';
    }

    public function calcularAjuste(float $montoBase): float
    {
        return 0.00;
    }

    public function calcularMontoFinal(float $montoBase): float
    {
        return round($montoBase, 2);
    }
}
