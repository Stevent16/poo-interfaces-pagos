<?php

require_once __DIR__ . '/src/Conexion.php';
require_once __DIR__ . '/src/MetodoPago.php';
require_once __DIR__ . '/src/PagoTarjeta.php';
require_once __DIR__ . '/src/PagoTransferencia.php';
require_once __DIR__ . '/src/PagoEfectivo.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$metodoSeleccionado = trim($_POST['metodo'] ?? '');
$montoRaw = str_replace(',', '.', trim($_POST['monto_base'] ?? ''));

if (!is_numeric($montoRaw) || (float) $montoRaw <= 0) {
    $_SESSION['flash_error'] = 'Ingresa un monto base válido mayor que cero.';
    header('Location: index.php');
    exit;
}

$montoBase = round((float) $montoRaw, 2);

$instancias = [
    'tarjeta' => new PagoTarjeta(),
    'transferencia' => new PagoTransferencia(),
    'efectivo' => new PagoEfectivo(),
];

$clave = strtolower($metodoSeleccionado);

if (!array_key_exists($clave, $instancias)) {
    $_SESSION['flash_error'] = 'Selecciona una modalidad de pago válida.';
    header('Location: index.php');
    exit;
}

/** @var MetodoPago $pago */
$pago = $instancias[$clave];

$nombreMetodo = $pago->getNombre();
$ajuste = $pago->calcularAjuste($montoBase);
$montoFinal = $pago->calcularMontoFinal($montoBase);

try {
    $conexion = (new Conexion())->conectar();

    $sql = 'INSERT INTO pagos (metodo, monto_base, ajuste, monto_final) VALUES (:metodo, :monto_base, :ajuste, :monto_final)';
    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        ':metodo' => $nombreMetodo,
        ':monto_base' => $montoBase,
        ':ajuste' => $ajuste,
        ':monto_final' => $montoFinal,
    ]);

    $_SESSION['flash_exito'] = sprintf(
        'Pago registrado (%s): Base %.2f | Ajuste %.2f | Final %.2f.',
        $nombreMetodo,
        $montoBase,
        $ajuste,
        $montoFinal
    );
} catch (Throwable $e) {
    $_SESSION['flash_error'] = 'Error al guardar el pago en la base de datos: ' . $e->getMessage();
}

header('Location: index.php');
exit;