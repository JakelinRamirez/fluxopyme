<?php /** @var array $periodos @var ?array $periodo @var ?array $bg */ $imp = !empty($impresion); ?>
<?php if (!$imp): ?>
<div class="page-head">
    <div><h2>Balance General</h2><p>Estado de Situación Financiera con validación de ecuación patrimonial (Activo = Pasivo + Patrimonio).</p></div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="balance/index">
            <select name="periodo" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $periodo['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($periodo): ?>
            <a href="<?= e(url('balance/excel', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
            <a href="<?= e(url('balance/imprimir', ['periodo' => $periodo['id_periodo']])) ?>" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir / PDF</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($bg && $bg['tiene_datos']): ?>
    <!-- Validación ecuación patrimonial -->
    <div class="alert <?= $bg['cuadra'] ? 'alert-success' : 'alert-danger' ?> d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <i class="bi <?= $bg['cuadra'] ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' ?> me-2"></i>
            <strong>Ecuación Patrimonial:</strong>
            Activo (<?= money($bg['total_activo']) ?>) <?= $bg['cuadra'] ? '=' : '≠' ?>
            Pasivo (<?= money($bg['total_pasivo']) ?>) + Patrimonio (<?= money($bg['total_patrimonio']) ?>) = <strong><?= money($bg['pasivo_mas_patrimonio']) ?></strong>
        </div>
        <span class="badge <?= $bg['cuadra'] ? 'bg-success' : 'bg-danger' ?>">
            <?= $bg['cuadra'] ? 'BALANCE CUADRADO' : 'DIFERENCIA: ' . money($bg['diferencia']) ?>
        </span>
    </div>

    <div class="row g-3">
        <!-- ACTIVOS -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span class="card-title">ACTIVO</span><strong><?= money($bg['total_activo']) ?></strong></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Cuenta</th><th class="num">Saldo (US$)</th></tr></thead>
                        <tbody>
                        <?php foreach ($bg['grupos'][1] as $f): if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue; ?>
                            <tr class="fin-row-<?= min(5, $f['nivel']) ?>">
                                <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                                <td class="num"><?= money($f['monto']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fin-total"><td>TOTAL ACTIVO</td><td class="num"><?= money($bg['total_activo']) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PASIVOS Y PATRIMONIO -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><span class="card-title">PASIVO Y PATRIMONIO</span><strong><?= money($bg['pasivo_mas_patrimonio']) ?></strong></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Cuenta</th><th class="num">Saldo (US$)</th></tr></thead>
                        <tbody>
                        <?php foreach ([2, 3] as $g): ?>
                            <?php foreach ($bg['grupos'][$g] as $f): if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue; ?>
                                <tr class="fin-row-<?= min(5, $f['nivel']) ?>">
                                    <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                                    <td class="num"><?= money($f['monto']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <tr class="fin-total"><td>TOTAL PASIVO + PATRIMONIO</td><td class="num"><?= money($bg['pasivo_mas_patrimonio']) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card"><div class="card-body text-center py-5 text-muted">No hay saldos registrados para este período. <a href="<?= e(url('saldo/index')) ?>">Capturar saldos</a>.</div></div>
<?php endif; ?>
