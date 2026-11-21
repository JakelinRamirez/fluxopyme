<?php /** @var array $proyeccion @var array $resultado */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><p><?= e($subtitulo) ?></p></div>
    <a href="<?= e(url('proyeccion/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>

<?php if ($resultado['sin_datos']): ?>
    <div class="alert alert-warning">No existen estados de resultados históricos para calcular esta proyección.</div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-header"><span class="card-title">Proyección de Utilidad Neta por escenario (US$)</span></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartProy"></canvas></div></div>
    </div>

    <div class="row g-3">
        <?php foreach ($resultado['escenarios'] as $clave => $esc): ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">
                            Escenario <?= e($esc['label']) ?>
                            <span class="badge <?= $clave === 'optimista' ? 'badge-soft-success' : ($clave === 'pesimista' ? 'badge-soft-danger' : 'badge-soft-primary') ?> ms-1">
                                <?= $esc['ajuste'] > 0 ? '+' : '' ?><?= num($esc['ajuste'], 1) ?>%
                            </span>
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-fin">
                            <thead><tr><th>Año</th><th class="num">Ventas</th><th class="num">Costo de ventas</th><th class="num">Utilidad bruta</th><th class="num">Gastos op.</th><th class="num">Utilidad op.</th><th class="num">Reserva + ISR</th><th class="num">Utilidad neta</th></tr></thead>
                            <tbody>
                            <?php foreach ($esc['filas'] as $f): ?>
                                <tr>
                                    <td class="fw-bold"><?= (int) $f['anio'] ?></td>
                                    <td class="num"><?= money($f['ventas']) ?></td>
                                    <td class="num"><?= money($f['costo_ventas']) ?></td>
                                    <td class="num"><?= money($f['utilidad_bruta']) ?></td>
                                    <td class="num"><?= money($f['gastos_operacion']) ?></td>
                                    <td class="num"><?= money($f['utilidad_operativa']) ?></td>
                                    <td class="num"><?= money($f['impuestos_y_res']) ?></td>
                                    <td class="num fw-bold <?= signo_class($f['utilidad_neta']) ?>"><?= money($f['utilidad_neta']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
    (function () {
        var hist = <?= js($resultado['historico']) ?>;
        var esc  = <?= js($resultado['escenarios']) ?>;
        var baseAnio = hist[hist.length - 1];
        var labels = hist.map(h => h.anio).concat(esc.base.filas.map(f => f.anio));
        var pad = hist.slice(0, -1).map(() => null).concat([baseAnio.utilidad_neta]);

        new Chart(document.getElementById('chartProy'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Histórico', data: hist.map(h => h.utilidad_neta), borderColor: '#22D3EE', backgroundColor: '#22D3EE', borderWidth: 3 },
                    { label: 'Optimista', data: pad.concat(esc.optimista.filas.map(f => f.utilidad_neta)), borderColor: '#10B981', borderDash: [5, 4], tension: .2 },
                    { label: 'Base',      data: pad.concat(esc.base.filas.map(f => f.utilidad_neta)),      borderColor: '#8B5CF6', borderWidth: 2.5, tension: .2 },
                    { label: 'Pesimista', data: pad.concat(esc.pesimista.filas.map(f => f.utilidad_neta)), borderColor: '#F43F5E', borderDash: [5, 4], tension: .2 }
                ]
            },
            options: { scales: { y: { ticks: { callback: v => FX.moneyShort(v) } } } }
        });
    })();
    </script>
<?php endif; ?>
