<?php /** @var array $periodos @var ?array $periodo @var ?array $resultado @var array $evolucion */ ?>
<div class="page-head">
    <div><h2>Ratios financieros</h2><p>9 indicadores clave divididos en Liquidez, Endeudamiento, Eficiencia y Rentabilidad.</p></div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="ratio/index">
            <select name="periodo" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $periodo['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($periodo): ?>
            <a href="<?= e(url('ratio/excel', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
            <a href="<?= e(url('ratio/comparacion', ['anio' => $periodo['anio']])) ?>" class="btn btn-primary btn-sm"><i class="bi bi-people me-1"></i>Comparar con el sector</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($resultado):
    $grupos = ['Liquidez' => [], 'Endeudamiento' => [], 'Eficiencia' => [], 'Rentabilidad' => []];
    foreach ($resultado['ratios'] as $k => $r) {
        $grupos[$r['grupo']][$k] = $r;
    }
?>
    <?php if ($resultado['uso_promedio_prev']): ?>
        <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle text-primary me-1"></i>Las rotaciones de inventarios y cuentas por cobrar se calcularon usando el saldo promedio entre <?= (int) $periodo['anio'] - 1 ?> y <?= (int) $periodo['anio'] ?>.</div>
    <?php endif; ?>

    <?php foreach ($grupos as $nomGrupo => $items): ?>
        <h6 class="text-uppercase fw-bold text-muted small mt-3 mb-2" style="letter-spacing:.08em"><?= e($nomGrupo) ?></h6>
        <div class="row g-3 mb-2">
            <?php foreach ($items as $r): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div class="fw-semibold" style="color:var(--fx-text-strong)"><?= e($r['nombre']) ?></div>
                                <span class="semaforo <?= e($r['semaforo']) ?>" title="Evaluación: <?= e($r['semaforo']) ?>"></span>
                            </div>
                            <div class="fs-3 fw-bold my-1 text-primary">
                                <?php if ($r['valor'] !== null): ?>
                                    <?= num($r['valor']) ?> <span class="fs-6 fw-normal text-muted"><?= e($r['unidad']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">N/D</span>
                                <?php endif; ?>
                                <?php if (!empty($r['extra'])): ?>
                                    <span class="badge badge-soft-primary fs-6 ms-1"><?= e($r['extra']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted mb-2"><code><?= e($r['formula']) ?></code></div>
                            <p class="small mb-0 text-secondary"><?= e($r['interpretacion']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php if (count($evolucion) >= 2): ?>
        <div class="card mt-4">
            <div class="card-header"><span class="card-title"><i class="bi bi-graph-up me-2 text-primary"></i>Evolución histórica de rentabilidad y endeudamiento (%)</span></div>
            <div class="card-body"><div class="chart-box sm"><canvas id="chartEvo"></canvas></div></div>
        </div>
        <script>
        (function () {
            var evo = <?= js($evolucion) ?>;
            new Chart(document.getElementById('chartEvo'), {
                type: 'line',
                data: {
                    labels: evo.map(e => e.anio),
                    datasets: [
                        { label: 'ROE (%)', data: evo.map(e => e.roe), borderColor: '#7C3AED', backgroundColor: '#7C3AED', tension: .25 },
                        { label: 'ROA (%)', data: evo.map(e => e.roa), borderColor: '#10B981', backgroundColor: '#10B981', tension: .25 },
                        { label: 'Margen neto (%)', data: evo.map(e => e.mv), borderColor: '#0EA5E9', backgroundColor: '#0EA5E9', tension: .25 },
                        { label: 'Endeudamiento (%)', data: evo.map(e => e.ge), borderColor: '#F59E0B', backgroundColor: '#F59E0B', borderDash: [5, 4], tension: .25 }
                    ]
                },
                options: { scales: { y: { ticks: { callback: v => v + '%' } } } }
            });
        })();
        </script>
    <?php endif; ?>
<?php endif; ?>
