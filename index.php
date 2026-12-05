<?php

require_once __DIR__ . '/src/Conexion.php';

session_start();

$mensajeExito = $_SESSION['flash_exito'] ?? null;
$mensajeError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

$pagos = [];
$errorConsulta = null;

try {
    $conexion = (new Conexion())->conectar();
    $stmt = $conexion->query(
        'SELECT id, metodo, monto_base, ajuste, monto_final, creado_en
         FROM pagos
         ORDER BY id DESC'
    );
    $pagos = $stmt->fetchAll();
} catch (Throwable $e) {
    $errorConsulta = 'No se pudo cargar el historial desde MySQL: ' . $e->getMessage();
}

function badgeMetodo(string $metodo): string
{
    return match (strtolower(trim($metodo))) {
        'tarjeta' => '<span class="badge rounded-pill text-bg-primary">Tarjeta</span>',
        'transferencia' => '<span class="badge rounded-pill text-bg-secondary">Transferencia</span>',
        'efectivo' => '<span class="badge rounded-pill text-bg-success">Efectivo</span>',
        default => '<span class="badge rounded-pill text-bg-dark">' . htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8') . '</span>',
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Pagos · POO, PHP y MySQL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            color: #1e293b;
        }
        .app-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
        }
        .app-subtitle {
            color: rgba(255, 255, 255, 0.88);
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
        }
        .card-header-clean {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 1.25rem;
        }
        .preview-box {
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 0.5rem;
        }
        .btn-exec {
            background-color: #1d4ed8;
            border-color: #1d4ed8;
            font-weight: 500;
        }
        .btn-exec:hover {
            background-color: #1e40af;
            border-color: #1e40af;
        }
    </style>
</head>
<body>
    <header class="app-header py-4 mb-4 shadow-sm">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="h4 mb-1 fw-semibold">Sistema de Registro de Pagos</h1>
                <p class="mb-0 app-subtitle small">
                    Gestión de cobros por modalidad mediante contratos POO y persistencia en MySQL
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-light text-dark">Interfaces POO</span>
                <span class="badge bg-light text-dark">PHP + PDO</span>
                <span class="badge bg-light text-dark">MySQL</span>
                <span class="badge bg-light text-dark">Bootstrap 5</span>
            </div>
        </div>
    </header>

    <main class="container pb-5">
        <?php if ($mensajeExito): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header-clean">
                        <h2 class="h6 mb-0 fw-semibold">Nueva operación</h2>
                    </div>
                    <div class="card-body p-4">
                        <form action="procesar.php" method="POST" id="formPago">
                            <div class="mb-3">
                                <label for="monto_base" class="form-label fw-medium">Monto base</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    class="form-control"
                                    id="monto_base"
                                    name="monto_base"
                                    placeholder="0.00"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="metodo" class="form-label fw-medium">Modalidad de pago</label>
                                <select class="form-select" id="metodo" name="metodo" required>
                                    <option value="" selected disabled>Selecciona una modalidad...</option>
                                    <option value="tarjeta">Tarjeta (+5% recargo)</option>
                                    <option value="transferencia">Transferencia (0% ajuste)</option>
                                    <option value="efectivo">Efectivo (-3% descuento)</option>
                                </select>
                            </div>

                            <div class="preview-box p-3 mb-4 small">
                                <div class="text-muted mb-2 fw-medium">Vista previa orientativa</div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-secondary">Ajuste estimado:</span>
                                    <span id="prevAjuste" class="fw-semibold">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-1">
                                    <span class="text-secondary">Total estimado:</span>
                                    <span id="prevTotal" class="fw-bold text-primary">0.00</span>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-exec w-100 py-2">
                                Registrar pago
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header-clean d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0 fw-semibold">Historial de operaciones</h2>
                        <span class="badge text-bg-light border text-secondary">
                            <?= count($pagos) ?> <?= count($pagos) === 1 ? 'registro' : 'registros' ?>
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($errorConsulta): ?>
                            <div class="p-4">
                                <div class="alert alert-warning mb-0">
                                    <?= htmlspecialchars($errorConsulta, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                        <?php elseif (count($pagos) === 0): ?>
                            <div class="p-4 text-muted">
                                Aún no hay operaciones registradas en la base de datos.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light small text-uppercase text-secondary">
                                        <tr>
                                            <th class="ps-3">#</th>
                                            <th>Modalidad</th>
                                            <th class="text-end">Base</th>
                                            <th class="text-end">Ajuste</th>
                                            <th class="text-end">Total</th>
                                            <th class="pe-3">Fecha</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pagos as $pago): ?>
                                            <?php
                                            $ajusteVal = (float) $pago['ajuste'];
                                            $ajusteTexto = ($ajusteVal > 0 ? '+' : '') . number_format($ajusteVal, 2);
                                            $claseAjuste = $ajusteVal > 0
                                                ? 'text-primary'
                                                : ($ajusteVal < 0 ? 'text-success' : 'text-muted');
                                            ?>
                                            <tr>
                                                <td class="ps-3 text-secondary"><?= (int) $pago['id'] ?></td>
                                                <td><?= badgeMetodo((string) $pago['metodo']) ?></td>
                                                <td class="text-end"><?= number_format((float) $pago['monto_base'], 2) ?></td>
                                                <td class="text-end fw-medium <?= $claseAjuste ?>"><?= $ajusteTexto ?></td>
                                                <td class="text-end fw-semibold"><?= number_format((float) $pago['monto_final'], 2) ?></td>
                                                <td class="pe-3 small text-secondary"><?= htmlspecialchars($pago['creado_en'], ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const montoInput = document.getElementById('monto_base');
            const metodoSelect = document.getElementById('metodo');
            const prevAjuste = document.getElementById('prevAjuste');
            const prevTotal = document.getElementById('prevTotal');

            const tasas = {
                tarjeta: 0.05,
                transferencia: 0.0,
                efectivo: -0.03
            };

            function actualizarVistaPrevia() {
                const monto = parseFloat(montoInput.value);
                const metodo = metodoSelect.value;

                if (isNaN(monto) || monto <= 0 || !Object.prototype.hasOwnProperty.call(tasas, metodo)) {
                    prevAjuste.textContent = '0.00';
                    prevTotal.textContent = '0.00';
                    return;
                }

                const ajuste = Math.round(monto * tasas[metodo] * 100) / 100;
                const total = Math.round((monto + ajuste) * 100) / 100;

                prevAjuste.textContent = (ajuste > 0 ? '+' : '') + ajuste.toFixed(2);
                prevTotal.textContent = total.toFixed(2);
            }

            montoInput.addEventListener('input', actualizarVistaPrevia);
            metodoSelect.addEventListener('change', actualizarVistaPrevia);
        })();
    </script>
</body>
</html>