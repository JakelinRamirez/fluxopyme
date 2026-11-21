<?php /** @var array $periodos @var int $anio @var array $comp */ ?>
<div class="page-head">
    <div>
        <h2>Comparador sectorial</h2>
        <p>Sector <strong><?= e($comp['empresa']['sector'] ?? '') ?></strong> · Promedio de competidoras del mismo sector (excluye a <?= e($comp['empresa']['nombre_comercial'] ?? '') ?>).</p>
    </div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="ratio/comparacion">
            <select name="anio" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['anio'] ?>"<?= selected($p['anio'], $anio) ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if (!$comp['sin_competidoras']): ?>
            <a href="<?= e(url('ratio/comparacionExcel', ['anio' => $anio])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($comp['sin_competidoras']): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>No existen otras empresas activas en el sector <strong><?= e($comp['empresa']['sector'] ?? '') ?></strong> con saldos registrados en <?= $anio ?>.</div>
<?php else: ?>
    <?php if ($comp['muestra_pequena']): ?>
        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Solo hay <strong><?= count($comp['competidoras']) ?></strong> empresa competidora con datos en <?= $anio ?>; la muestra sectorial es reducida.</div>
    <?php else: ?>
        <div class="alert alert-light border small d-flex flex-wrap gap-2 align-items-center">
            <span><i class="bi bi-buildings text-primary me-1"></i><strong>Empresas competidoras promediadas (<?= count($comp['competidoras']) ?>):</strong></span>
            <?php foreach ($comp['competidoras'] as $c): ?>
                <span class="badge badge-soft-primary"><?= e($c['nombre']) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><span class="card-title">Comparativo visual · <?= e($comp['empresa']['nombre_comercial']) ?> vs. Promedio del sector (<?= $anio ?>)</span></div>
        <div class="card-body"><div class="chart-box"><canvas id="chartComp"></canvas></div></div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle table-fin">
                <thead>
                <tr>
                    <th>Categoría</th><th>Indicador</th><th class="num"><?= e($comp['empresa']['nombre_comercial']) ?></th>
                    <th class="num">Promedio sector</th><th class="num">Diferencia</th><th>Evaluación</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($comp['filas'] as $f): $u = $f['unidad'] === '%' ? ' %' : ' ' . $f['unidad']; ?>
                    <tr>
                        <td class="small text-muted"><?= e($f['grupo']) ?></td>
                        <td>
                            <div class="fw-medium"><?= e($f['nombre']) ?></div>
                            <small class="text-muted"><?= $f['mayor_mejor'] ? 'Mayor es mejor' : 'Menor es mejor' ?></small>
                        </td>
                        <td class="num fw-bold"><?= $f['empresa'] !== null ? num($f['empresa']) . $u : 'N/D' ?></td>
                        <td class="num"><?= $f['sector'] !== null ? num($f['sector']) . $u : 'N/D' ?></td>
                        <td class="num"><?= $f['diferencia'] !== null ? ($f['diferencia'] > 0 ? '+' : '') . num($f['diferencia']) . $u : '—' ?></td>
                        <td><span class="badge badge-soft-<?= e($f['clase']) ?>"><?= e($f['evaluacion']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        var filas = <?= js(array_values($comp['filas'])) ?>;
        new Chart(document.getElementById('chartComp'), {
            type: 'bar',
            data: {
                labels: filas.map(f => f.nombre),
                datasets: [
                    { label: <?= js($comp['empresa']['nombre_comercial']) ?>, data: filas.map(f => f.empresa ?? 0), backgroundColor: '#7C3AED', borderRadius: 6 },
                    { label: 'Promedio sector (sin la empresa)', data: filas.map(f => f.sector ?? 0), backgroundColor: '#C4B5FD', borderRadius: 6 }
                ]
            },
            options: { plugins: { legend: { position: 'top' } }, scales: { x: { ticks: { maxRotation: 30, minRotation: 15 } } } }
        });
    })();
    </script>
<?php endif; ?>
