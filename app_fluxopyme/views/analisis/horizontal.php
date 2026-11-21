<?php /** @var array $periodos @var ?array $pBase @var ?array $pComp @var ?array $analisis */ ?>
<div class="page-head">
    <div><h2>Análisis horizontal</h2><p>Variación absoluta (Δ US$) y porcentual (%) cuenta por cuenta entre dos períodos.</p></div>
    <?php if ($analisis && $pBase && $pComp): ?>
        <a href="<?= e(url('analisis/horizontalExcel', ['base' => $pBase['id_periodo'], 'comp' => $pComp['id_periodo']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel (.xlsx)</a>
    <?php endif; ?>
</div>

<form class="filter-bar row g-2 align-items-end" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="analisis/horizontal">
    <div class="col-md-4">
        <label class="form-label">Período base (t₀)</label>
        <select name="base" class="form-select form-select-sm">
            <?php foreach ($periodos as $p): ?>
                <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $pBase['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?> (<?= (int) $p['saldos'] ?> saldos)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Período comparado (t₁)</label>
        <select name="comp" class="form-select form-select-sm">
            <?php foreach ($periodos as $p): ?>
                <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $pComp['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?> (<?= (int) $p['saldos'] ?> saldos)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 d-grid">
        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-arrows-expand-vertical me-1"></i>Comparar períodos</button>
    </div>
</form>

<?php if ($analisis && $pBase && $pComp): ?>
    <div class="row g-3 mb-4">
        <?php foreach (['activo' => 'Total Activo', 'pasivo' => 'Total Pasivo', 'patrimonio' => 'Patrimonio'] as $k => $lbl): $t = $analisis['totales'][$k]; ?>
            <div class="col-md-4">
                <div class="kpi">
                    <div class="label"><?= e($lbl) ?> (<?= (int) $pBase['anio'] ?> → <?= (int) $pComp['anio'] ?>)</div>
                    <div class="value <?= signo_class($t['delta']) ?>"><?= ($t['delta'] > 0 ? '+' : '') . money($t['delta']) ?></div>
                    <div class="hint">
                        <span class="badge badge-soft-<?= e($t['clase']) ?>"><i class="bi <?= e($t['icono']) ?> me-1"></i><?= e($t['estado']) ?> (<?= pct($t['pct']) ?>)</span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#ah-bg" type="button">Balance General</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ah-er" type="button">Estado de Resultados</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="ah-bg">
            <div class="card">
                <div class="card-header"><span class="card-title">Balance General · <?= (int) $pBase['anio'] ?> vs <?= (int) $pComp['anio'] ?></span><small class="text-muted">Umbral estabilidad: ±<?= num($analisis['umbral'], 1) ?>%</small></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-fin">
                        <thead><tr><th>Cuenta</th><th class="num"><?= (int) $pBase['anio'] ?></th><th class="num"><?= (int) $pComp['anio'] ?></th><th class="num">Δ US$</th><th class="num">% Δ</th><th>Tendencia</th></tr></thead>
                        <tbody>
                        <?php foreach ([1, 2, 3] as $g): foreach ($analisis['balance'][$g] as $f): ?>
                            <tr class="fin-row-<?= min(5, $f['nivel']) ?>">
                                <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                                <td class="num"><?= money($f['base']) ?></td>
                                <td class="num"><?= money($f['actual']) ?></td>
                                <td class="num <?= signo_class($f['delta']) ?>"><?= ($f['delta'] > 0 ? '+' : '') . money($f['delta']) ?></td>
                                <td class="num <?= signo_class($f['pct']) ?>"><?= pct($f['pct']) ?></td>
                                <td><span class="badge badge-soft-<?= e($f['clase']) ?>"><i class="bi <?= e($f['icono']) ?> me-1"></i><?= e($f['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="ah-er">
            <div class="card">
                <div class="card-header"><span class="card-title">Estado de Resultados · <?= (int) $pBase['anio'] ?> vs <?= (int) $pComp['anio'] ?></span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-fin">
                        <thead><tr><th>Rubro</th><th class="num"><?= (int) $pBase['anio'] ?></th><th class="num"><?= (int) $pComp['anio'] ?></th><th class="num">Δ US$</th><th class="num">% Δ</th><th>Tendencia</th></tr></thead>
                        <tbody>
                        <?php foreach ($analisis['resultados_resumen'] as $r): ?>
                            <tr class="<?= $r['destacado'] ? 'fin-highlight' : '' ?>">
                                <td><?= e($r['nombre']) ?></td>
                                <td class="num"><?= money($r['base']) ?></td>
                                <td class="num"><?= money($r['actual']) ?></td>
                                <td class="num <?= signo_class($r['delta']) ?>"><?= ($r['delta'] > 0 ? '+' : '') . money($r['delta']) ?></td>
                                <td class="num <?= signo_class($r['pct']) ?>"><?= pct($r['pct']) ?></td>
                                <td><span class="badge badge-soft-<?= e($r['clase']) ?>"><i class="bi <?= e($r['icono']) ?> me-1"></i><?= e($r['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card"><div class="card-body text-center py-5 text-muted">Se requieren al menos dos períodos fiscales para realizar el análisis horizontal.</div></div>
<?php endif; ?>
