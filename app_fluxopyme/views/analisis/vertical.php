<?php /** @var array $periodos @var ?array $periodo @var ?array $analisis */ ?>
<div class="page-head">
    <div><h2>Análisis vertical</h2><p>Peso porcentual de cada cuenta respecto al total de su grupo (Activos, Pasivos, Patrimonio) y sobre ventas netas.</p></div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="analisis/vertical">
            <select name="periodo" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $periodo['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($periodo): ?>
            <a href="<?= e(url('analisis/verticalExcel', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($analisis && $periodo): ?>
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span class="card-title"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Composición del Balance (<?= (int) $periodo['anio'] ?>)</span></div>
                <div class="card-body"><div class="chart-box sm"><canvas id="chartVertBg"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span class="card-title"><i class="bi bi-percent me-2 text-primary"></i>Estructura de Resultados (% sobre Ventas)</span></div>
                <div class="card-body"><div class="chart-box sm"><canvas id="chartVertEr"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><span class="card-title">Balance General · Análisis vertical (<?= (int) $periodo['anio'] ?>)</span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Cuenta contable</th><th class="num">Monto (US$)</th><th class="num">% del grupo</th><th style="width:100px">Peso</th></tr></thead>
                        <tbody>
                        <?php foreach ([1, 2, 3] as $g): foreach ($analisis['balance'][$g] as $f): if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue; ?>
                            <tr class="fin-row-<?= min(5, $f['nivel']) ?>">
                                <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                                <td class="num"><span class="num-pill"><?= money($f['monto']) ?></span></td>
                                <td class="num">
                                    <?php if ($f['peso'] !== null): ?>
                                        <span class="pct-pill <?= $f['nivel'] === 1 ? 'total' : '' ?>"><?= pct($f['peso']) ?></span>
                                    <?php else: ?>
                                        <span class="pct-pill muted">N/D</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($f['peso'] !== null): ?>
                                        <div class="progress" style="height:6px"><div class="progress-bar bg-primary" style="width:<?= min(100, max(0, abs($f['peso']))) ?>%"></div></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><span class="card-title">Estado de Resultados (% s/ Ventas)</span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Rubro</th><th class="num">Monto</th><th class="num">% Ventas</th></tr></thead>
                        <tbody>
                        <?php foreach ($analisis['er_resumen'] as $idx => $r): ?>
                            <tr class="<?= $r['destacado'] ? 'fin-highlight' : '' ?>">
                                <td><?= e($r['nombre']) ?></td>
                                <td class="num"><span class="num-pill"><?= money($r['monto']) ?></span></td>
                                <td class="num">
                                    <?php if ($r['peso'] !== null): ?>
                                        <span class="pct-pill <?= $idx === 0 ? 'total' : '' ?>"><?= pct($r['peso']) ?></span>
                                    <?php else: ?>
                                        <span class="pct-pill muted">N/D</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var bases = <?= js($analisis['bases']) ?>;
        new Chart(document.getElementById('chartVertBg'), {
            type: 'bar',
            data: {
                labels: ['Total Activo', 'Total Pasivo', 'Patrimonio'],
                datasets: [{ label: 'US$', data: [bases[1], bases[2], bases[3]], backgroundColor: ['#8B5CF6', '#F59E0B', '#10B981'], borderRadius: 8 }]
            },
            options: {
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return FX.money(c.parsed.y); } } } },
                scales: { y: { ticks: { callback: function (v) { return FX.moneyShort(v); } } } }
            }
        });

        var er = <?= js(array_values(array_filter($analisis['er_resumen'], fn($x) => in_array($x['nombre'], ['Costo de ventas', 'Gastos de operación', 'Utilidad operativa', 'Impuesto sobre la renta', 'Utilidad neta'], true)))) ?>;
        new Chart(document.getElementById('chartVertEr'), {
            type: 'bar',
            data: {
                labels: er.map(function (x) { return x.nombre; }),
                datasets: [{ label: '% sobre Ventas', data: er.map(function (x) { return x.peso || 0; }), backgroundColor: FX.colors, borderRadius: 6 }]
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.parsed.x.toFixed(2) + '%'; } } } },
                scales: { x: { ticks: { callback: function (v) { return v + '%'; } } } }
            }
        });
    })();
    </script>
<?php endif; ?>
