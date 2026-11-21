<?php /** @var array $presupuesto @var array $comp */ $t = $comp['totales']; ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><p><?= e($subtitulo) ?></p></div>
    <div class="d-flex gap-2">
        <?php if (can('presupuestos.gestionar')): ?>
            <a href="<?= e(url('presupuesto/editar', ['id' => $presupuesto['id_presupuesto']])) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Editar montos</a>
        <?php endif; ?>
        <a href="<?= e(url('presupuesto/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi"><div class="label">Ingresos (Real / Pres.)</div><div class="value text-success"><?= money($t['ingresos_real']) ?></div><div class="hint">Presupuesto: <?= money($t['ingresos_pres']) ?></div></div></div>
    <div class="col-md-4"><div class="kpi"><div class="label">Gastos (Real / Pres.)</div><div class="value text-danger"><?= money($t['gastos_real']) ?></div><div class="hint">Presupuesto: <?= money($t['gastos_pres']) ?></div></div></div>
    <div class="col-md-4"><div class="kpi primary"><div class="label">Resultado (Real / Pres.)</div><div class="value"><?= money($t['resultado_real']) ?></div><div class="hint">Esperado: <?= money($t['resultado_pres']) ?></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><span class="card-title">Evolución mensual · Gasto presupuestado vs. Gasto real</span></div>
    <div class="card-body"><div class="chart-box sm"><canvas id="chartPres"></canvas></div></div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Detalle por cuenta contable</span></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover table-fin">
            <thead><tr><th>Cuenta</th><th>Tipo</th><th class="num">Presupuesto</th><th class="num">Ejecución real</th><th class="num">Variación</th><th class="num">% Ejec.</th><th>Control</th></tr></thead>
            <tbody>
            <?php foreach ($comp['filas'] as $f): ?>
                <tr>
                    <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                    <td><span class="badge <?= $f['grupo'] === 4 ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= $f['grupo'] === 4 ? 'Ingreso' : 'Gasto' ?></span></td>
                    <td class="num"><?= money($f['presupuesto']) ?></td>
                    <td class="num fw-semibold"><?= money($f['real']) ?></td>
                    <td class="num <?= signo_class($f['grupo'] === 4 ? $f['variacion'] : -$f['variacion']) ?>"><?= ($f['variacion'] > 0 ? '+' : '') . money($f['variacion']) ?></td>
                    <td class="num"><?= pct($f['ejecucion']) ?></td>
                    <td>
                        <?php if ($f['alerta']): ?>
                            <span class="badge badge-soft-danger"><i class="bi bi-exclamation-triangle me-1"></i>Excedido</span>
                        <?php else: ?>
                            <span class="badge badge-soft-success">Dentro de meta</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
(function () {
    var m = <?= js($comp['mensual']) ?>;
    new Chart(document.getElementById('chartPres'), {
        type: 'bar',
        data: {
            labels: m.map(x => x.label),
            datasets: [
                { label: 'Gasto presupuestado', data: m.map(x => x.pres_gas), backgroundColor: '#DDD6FE', borderRadius: 5 },
                { label: 'Gasto real', data: m.map(x => x.real_gas), backgroundColor: '#7C3AED', borderRadius: 5 }
            ]
        },
        options: { scales: { y: { ticks: { callback: v => FX.moneyShort(v) } } } }
    });
})();
</script>
