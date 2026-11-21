<?php /** @var array $periodos @var ?array $periodo @var array $porGrupo @var array $saldos @var ?array $bg */
$abierto = $periodo && Periodo::estaAbierto($periodo) && can('saldos.gestionar');
?>
<div class="page-head">
    <div>
        <h2>Saldos por período</h2>
        <p>Registre los saldos de las cuentas de movimiento o consolide desde ingresos y gastos.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="saldo/index">
            <select name="periodo" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $periodo['id_periodo'] ?? '') ?>>
                        Período <?= (int) $p['anio'] ?> (<?= e($p['estado']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($abierto): ?>
            <form method="post" action="<?= e(url('saldo/consolidar')) ?>" data-confirm="Esto actualizará los saldos de las cuentas 4.* y 5.* a partir de las transacciones activas del período. ¿Continuar?">
                <?= csrf_field() ?>
                <input type="hidden" name="id_periodo" value="<?= (int) $periodo['id_periodo'] ?>">
                <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Consolidar desde ingresos/gastos</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($periodo): ?>
    <?php if ($bg && $bg['tiene_datos']): ?>
        <div class="alert <?= $bg['cuadra'] ? 'alert-success' : 'alert-warning' ?> d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong>Ecuación patrimonial (<?= (int) $periodo['anio'] ?>):</strong>
                Activo <?= money($bg['total_activo']) ?> · Pasivo + Patrimonio <?= money($bg['pasivo_mas_patrimonio']) ?>
                <?php if ($bg['cuadra']): ?>
                    <span class="badge bg-success ms-2">Cuadrado</span>
                <?php else: ?>
                    <span class="badge bg-danger ms-2">Diferencia: <?= money($bg['diferencia']) ?></span>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(url('balance/index', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-sm btn-soft">Ver Balance</a>
                <a href="<?= e(url('resultados/index', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-sm btn-soft">Ver Resultados</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$abierto && $periodo): ?>
        <div class="alert alert-info small"><i class="bi bi-lock me-1"></i>Este período está <strong><?= e($periodo['estado']) ?></strong> (o su rol es de solo lectura). Los saldos se muestran en modo consulta.</div>
    <?php endif; ?>

    <div class="alert alert-light border small mb-3">
        <i class="bi bi-info-circle text-primary me-1"></i>Ingrese los saldos en valores positivos. Las contra-cuentas (como <em>Depreciación acumulada</em>, <em>Estimación para incobrables</em> y <em>Devoluciones sobre ventas</em>) restan automáticamente según su naturaleza contable.
    </div>

    <form method="post" action="<?= e(url('saldo/guardar')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id_periodo" value="<?= (int) $periodo['id_periodo'] ?>">

        <ul class="nav nav-tabs mb-3" role="tablist">
            <?php foreach (Cuenta::GRUPOS as $g => $info): ?>
                <li class="nav-item">
                    <button class="nav-link <?= $g === 1 ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-g<?= $g ?>" type="button"><?= $g ?>. <?= e($info['nombre']) ?></button>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content">
            <?php foreach (Cuenta::GRUPOS as $g => $info): ?>
                <div class="tab-pane fade <?= $g === 1 ? 'show active' : '' ?>" id="tab-g<?= $g ?>">
                    <div class="card">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle">
                                <thead><tr><th style="width:120px">Código</th><th>Cuenta</th><th style="width:120px">Naturaleza</th><th class="num" style="width:200px">Saldo (US$)</th></tr></thead>
                                <tbody>
                                <?php foreach ($porGrupo[$g] as $c):
                                    $contra = Cuenta::signoEnGrupo($c) === -1;
                                    $val = $saldos[(int) $c['id_cuenta']] ?? 0.0; ?>
                                    <tr>
                                        <td><span class="codigo"><?= e($c['codigo']) ?></span></td>
                                        <td><?= e($c['nombre']) ?> <?php if ($contra): ?><span class="badge badge-soft-warning ms-1">Resta</span><?php endif; ?></td>
                                        <td><span class="small text-muted"><?= e($c['naturaleza']) ?></span></td>
                                        <td class="num">
                                            <input type="number" step="0.01" class="form-control form-control-sm text-end"
                                                   name="saldos[<?= (int) $c['id_cuenta'] ?>]"
                                                   value="<?= number_format((float) $val, 2, '.', '') ?>"
                                                   <?= $abierto ? '' : 'readonly' ?>>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($abierto): ?>
            <div class="mt-3 d-flex justify-content-end">
                <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Guardar todos los saldos</button>
            </div>
        <?php endif; ?>
    </form>
<?php endif; ?>
