<?php /** @var string $desde @var string $hasta @var string $tipo @var array $resumen @var array $porCategoria @var array $movimientos */ ?>
<div class="page-head">
    <div><h2>Reportes por período</h2><p>Resultados consolidados, desglose por categoría y exportación.</p></div>
    <?php if (can('reportes.exportar')): ?>
        <div class="d-flex gap-2">
            <a href="<?= e(url('reporte/excel', compact('desde', 'hasta', 'tipo'))) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
            <a href="<?= e(url('reporte/csv', compact('desde', 'hasta', 'tipo'))) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="<?= e(url('reporte/imprimir', compact('desde', 'hasta', 'tipo'))) ?>" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir / PDF</a>
        </div>
    <?php endif; ?>
</div>

<form class="filter-bar row g-2 align-items-end" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="reporte/index">
    <div class="col-md-3"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control form-control-sm" value="<?= e($desde) ?>"></div>
    <div class="col-md-3"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($hasta) ?>"></div>
    <div class="col-md-3">
        <label class="form-label">Tipo</label>
        <select name="tipo" class="form-select form-select-sm">
            <option value="">Ingresos y gastos</option>
            <option value="INGRESO"<?= selected($tipo, 'INGRESO') ?>>Solo ingresos</option>
            <option value="GASTO"<?= selected($tipo, 'GASTO') ?>>Solo gastos</option>
        </select>
    </div>
    <div class="col-md-3 d-grid"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-search me-1"></i>Generar informe</button></div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="kpi primary"><div class="label">Ingresos totales</div><div class="value"><?= money($resumen['ingresos']) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi"><div class="label">Gastos totales</div><div class="value text-danger"><?= money($resumen['gastos']) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi"><div class="label">Resultado financiero</div><div class="value <?= signo_class($resumen['resultado']) ?>"><?= money($resumen['resultado']) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi"><div class="label">% Gastos / Ingresos</div><div class="value text-primary"><?= pct($resumen['porcentaje_gastos']) ?></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><span class="card-title">Resumen por categoría</span></div>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead><tr><th>Categoría</th><th>Tipo</th><th class="num">Movs.</th><th class="num">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($porCategoria as $c): ?>
                        <tr>
                            <td><?= e($c['nombre']) ?></td>
                            <td><span class="badge <?= $c['tipo'] === 'INGRESO' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e($c['tipo']) ?></span></td>
                            <td class="num"><?= (int) $c['movimientos'] ?></td>
                            <td class="num fw-semibold"><?= money($c['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><span class="card-title">Gráfico por categoría</span></div>
            <div class="card-body"><div class="chart-box"><canvas id="chartRepCat"></canvas></div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Detalle de movimientos (<?= count($movimientos) ?>)</span></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Comprobante</th><th class="num">Monto</th></tr></thead>
            <tbody>
            <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td class="small"><?= fecha($m['fecha']) ?></td>
                    <td><span class="badge <?= $m['tipo'] === 'INGRESO' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e($m['tipo']) ?></span></td>
                    <td><?= e($m['categoria']) ?></td>
                    <td><?= e($m['concepto']) ?></td>
                    <td class="small text-muted"><?= e($m['tipo_comprobante']) ?> <?= e($m['numero_comprobante'] ?? '') ?></td>
                    <td class="num fw-semibold"><?= money($m['monto']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
(function () {
    var data = <?= js($porCategoria) ?>;
    if (!data.length) return;
    new Chart(document.getElementById('chartRepCat'), {
        type: 'bar',
        data: {
            labels: data.map(d => d.nombre),
            datasets: [{ label: 'Total (US$)', data: data.map(d => Number(d.total)), backgroundColor: data.map(d => d.tipo === 'INGRESO' ? '#10B981' : '#7C3AED'), borderRadius: 6 }]
        },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { ticks: { callback: v => FX.moneyShort(v) } } } }
    });
})();
</script>
