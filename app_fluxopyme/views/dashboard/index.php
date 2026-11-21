<?php
/** @var int $anio @var array $periodos @var array $resumen @var array $mensual @var array $gastosCat @var array $recientes @var ?array $ultimoConSaldos @var ?array $bg @var ?array $er */
$usuario = Auth::user();
$empresa = Auth::empresa();
$acciones = array_values(array_filter([
    can('transacciones.crear') ? ['Registrar movimiento', 'transaccion/crear', 'bi-plus-circle'] : null,
    can('empresas.gestionar')  ? ['Gestionar empresas',   'empresa/index',     'bi-buildings'] : null,
    can('catalogo.ver')        ? ['Catálogo de cuentas',  'catalogo/index',    'bi-diagram-3'] : null,
    can('estados.ver')         ? ['Balance General',      'balance/index',     'bi-bank'] : null,
    can('ratios.ver')          ? ['Análisis de ratios',   'ratio/index',       'bi-pie-chart'] : null,
    can('reportes.ver')        ? ['Reportes ejecutivos',  'reporte/index',     'bi-file-earmark-bar-graph'] : null,
]));
$acciones = array_slice($acciones, 0, 4);
?>

<!-- Banner ejecutivo de bienvenida -->
<section class="fx-welcome-banner">
    <div>
        <span class="fx-banner-pill"><i class="bi bi-cpu"></i>ANF115 · GRUPO 02 · EL SALVADOR (USD)</span>
        <h2>¡Bienvenido/a, <?= e($usuario['nombre'] ?? '') ?>!</h2>
        <p><?= e($empresa['razon_social'] ?? '') ?> · Sector <?= e($empresa['sector'] ?? '') ?> · NIT <?= e($empresa['nit'] ?? '—') ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="dashboard/index">
            <select name="anio" class="form-select form-select-sm" data-autosubmit aria-label="Año" style="min-width:120px;background:rgba(15,8,35,.65);color:#fff;border-color:rgba(196,181,253,.35)">
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['anio'] ?>"<?= selected($p['anio'], $anio) ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if (can('transacciones.crear')): ?>
            <a href="<?= e(url('transaccion/crear', ['tipo' => 'INGRESO'])) ?>" class="btn btn-sm btn-primary fx-glow-btn"><i class="bi bi-plus-lg me-1"></i>Ingreso</a>
            <a href="<?= e(url('transaccion/crear', ['tipo' => 'GASTO'])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-dash-lg me-1"></i>Gasto</a>
        <?php endif; ?>
    </div>
</section>

<!-- 4 KPIs ejecutivos (Criterio 5) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi primary">
            <div class="icon icon-primary"><i class="bi bi-arrow-down-left-circle"></i></div>
            <div class="label">Ingresos totales (<?= $anio ?>)</div>
            <div class="value"><?= money($resumen['ingresos']) ?></div>
            <div class="hint"><?= (int) $resumen['cantidad'] ?> movimientos registrados</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi">
            <div class="icon icon-danger"><i class="bi bi-arrow-up-right-circle"></i></div>
            <div class="label">Gastos totales (<?= $anio ?>)</div>
            <div class="value text-danger"><?= money($resumen['gastos']) ?></div>
            <div class="hint">Egresos operativos del año</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi">
            <div class="icon <?= $resumen['resultado'] >= 0 ? 'icon-success' : 'icon-danger' ?>"><i class="bi bi-cash-coin"></i></div>
            <div class="label">Resultado financiero</div>
            <div class="value <?= signo_class($resumen['resultado']) ?>"><?= money($resumen['resultado']) ?></div>
            <div class="hint"><?= $resumen['resultado'] >= 0 ? 'Superávit operativo' : 'Déficit operativo' ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi">
            <div class="icon icon-info"><i class="bi bi-percent"></i></div>
            <div class="label">% Gastos / Ingresos</div>
            <div class="value text-cyan"><?= pct($resumen['porcentaje_gastos']) ?></div>
            <div class="hint"><?= $resumen['porcentaje_gastos'] !== null ? 'Margen neto: ' . pct($resumen['margen_neto']) : 'Sin ingresos base' ?></div>
        </div>
    </div>
</div>

<!-- Acciones rápidas -->
<?php if ($acciones): ?>
<div class="card mb-4">
    <div class="card-header">
        <span class="card-title"><i class="bi bi-lightning-charge-fill me-2 text-primary"></i>Acciones rápidas</span>
    </div>
    <div class="card-body">
        <div class="fx-quick-grid">
            <?php foreach ($acciones as [$lbl, $ruta, $ico]): ?>
                <a href="<?= e(url($ruta)) ?>" class="fx-quick-tile">
                    <i class="bi <?= e($ico) ?>"></i>
                    <span><?= e($lbl) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Gráficos ejecutivos -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <span class="card-title"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Flujo mensual: Ingresos vs. Gastos (<?= $anio ?>)</span>
                <?php if (can('reportes.ver')): ?>
                    <a href="<?= e(url('reporte/index', ['desde' => "$anio-01-01", 'hasta' => "$anio-12-31"])) ?>" class="btn btn-sm btn-soft">Ver reporte</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="chart-box"><canvas id="chartMensual"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <span class="card-title"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Distribución de gastos</span>
            </div>
            <div class="card-body">
                <?php if ($gastosCat): ?>
                    <div class="chart-box"><canvas id="chartGastos"></canvas></div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">Sin gastos registrados en <?= $anio ?>.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Movimientos recientes + Entorno operativo y resumen contable -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <span class="card-title"><i class="bi bi-clock-history me-2 text-primary"></i>Últimos movimientos</span>
                <?php if (can('transacciones.ver')): ?>
                    <a href="<?= e(url('transaccion/index')) ?>" class="btn btn-sm btn-soft">Ver todos</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th class="num">Monto</th></tr></thead>
                    <tbody>
                    <?php if ($recientes): foreach ($recientes as $r): ?>
                        <tr>
                            <td class="text-muted small"><?= fecha($r['fecha']) ?></td>
                            <td>
                                <div class="fw-medium"><?= e($r['concepto']) ?></div>
                                <small class="text-muted"><?= e($r['tipo_comprobante']) ?> <?= e($r['numero_comprobante'] ?? '') ?></small>
                            </td>
                            <td><span class="badge <?= $r['tipo'] === 'INGRESO' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e($r['categoria']) ?></span></td>
                            <td class="num fw-semibold <?= $r['tipo'] === 'INGRESO' ? 'text-success' : 'text-danger' ?>">
                                <?= $r['tipo'] === 'INGRESO' ? '+' : '-' ?><?= money($r['monto']) ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No hay movimientos registrados.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">
                <span class="card-title"><i class="bi bi-hdd-stack me-2 text-primary"></i>Entorno operativo y cierre <?= $ultimoConSaldos ? '(' . (int) $ultimoConSaldos['anio'] . ')' : '' ?></span>
                <?php if (can('estados.ver')): ?>
                    <a href="<?= e(url('balance/index')) ?>" class="btn btn-sm btn-soft">Balance</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Plataforma</span>
                    <strong class="text-primary"><?= APP_NAME ?> v<?= APP_VERSION ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Rol activo</span>
                    <span class="badge badge-soft-primary"><?= e($usuario['rol'] ?? '') ?></span>
                </div>
                <?php if ($bg && $bg['tiene_datos']): ?>
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">Total Activos (<?= (int) $ultimoConSaldos['anio'] ?>)</span>
                        <span class="num-pill"><?= money($bg['total_activo']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">Pasivo + Patrimonio</span>
                        <span class="num-pill"><?= money($bg['pasivo_mas_patrimonio']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">Ecuación patrimonial</span>
                        <span class="badge <?= $bg['cuadra'] ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                            <?= $bg['cuadra'] ? 'Cuadrada (A = P + C)' : 'Descuadre: ' . money($bg['diferencia']) ?>
                        </span>
                    </div>
                    <?php if ($er && $er['tiene_datos']): ?>
                        <div class="d-flex justify-content-between py-2 small">
                            <span class="text-muted">Utilidad neta (<?= (int) $ultimoConSaldos['anio'] ?>)</span>
                            <strong class="num <?= signo_class($er['utilidad_neta']) ?>"><?= money($er['utilidad_neta']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <?php if (can('ratios.ver')): ?>
                            <a href="<?= e(url('ratio/index')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-pie-chart me-1"></i>Ver 9 ratios</a>
                            <a href="<?= e(url('ratio/comparacion')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-trophy me-1"></i>Comparador sectorial</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">Aún no hay saldos contables registrados para estados financieros.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var mensual = <?= js($mensual) ?>;
    new Chart(document.getElementById('chartMensual'), {
        type: 'bar',
        data: {
            labels: mensual.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Ingresos', data: mensual.map(function (m) { return m.ingresos; }), backgroundColor: '#7C3AED', borderRadius: 6 },
                { label: 'Gastos',   data: mensual.map(function (m) { return m.gastos; }),   backgroundColor: 'rgba(196, 181, 253, 0.35)', borderColor: '#A78BFA', borderWidth: 1, borderRadius: 6 },
                { label: 'Resultado', type: 'line', data: mensual.map(function (m) { return m.resultado; }), borderColor: '#22D3EE', backgroundColor: '#22D3EE', tension: 0.3, borderWidth: 2, pointRadius: 3 }
            ]
        },
        options: {
            plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + FX.money(c.parsed.y); } } } },
            scales: { y: { ticks: { callback: function (v) { return FX.moneyShort(v); } } } }
        }
    });

    var gEl = document.getElementById('chartGastos');
    if (gEl) {
        var cats = <?= js(array_slice($gastosCat, 0, 7)) ?>;
        new Chart(gEl, {
            type: 'doughnut',
            data: {
                labels: cats.map(function (c) { return c.nombre; }),
                datasets: [{
                    data: cats.map(function (c) { return Number(c.total); }),
                    backgroundColor: FX.colors,
                    borderWidth: 2,
                    borderColor: FX.theme() === 'dark' ? '#120B24' : '#FFFFFF'
                }]
            },
            options: {
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12 } },
                    tooltip: { callbacks: { label: function (c) { return c.label + ': ' + FX.money(c.parsed); } } }
                }
            }
        });
    }
})();
</script>
