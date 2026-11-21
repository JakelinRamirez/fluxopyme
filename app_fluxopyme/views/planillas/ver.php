<?php /** @var array $planilla @var array $detalle */ $imp = !empty($impresion);
$tot = ['sal' => 0, 'agui' => 0, 'q25' => 0, 'isss_l' => 0, 'afp_l' => 0, 'renta' => 0, 'liq' => 0, 'isss_p' => 0, 'afp_p' => 0, 'ins' => 0];
foreach ($detalle as $d) {
    $tot['sal'] += $d['salario']; $tot['agui'] += $d['aguinaldo']; $tot['q25'] += $d['quincena25'];
    $tot['isss_l'] += $d['isss_laboral']; $tot['afp_l'] += $d['afp_laboral'];
    $tot['renta'] += $d['renta']; $tot['liq'] += $d['liquido'];
    $tot['isss_p'] += $d['isss_patronal']; $tot['afp_p'] += $d['afp_patronal']; $tot['ins'] += $d['insaforp'];
}
$hayAgui = ((int) $planilla['mes'] === 12 || $tot['agui'] > 0);
$hayQ25  = ((int) $planilla['mes'] === 1  || $tot['q25'] > 0);
$costoEmpresa = $tot['sal'] + $tot['agui'] + $tot['q25'] + $tot['isss_p'] + $tot['afp_p'] + $tot['ins'];
?>
<?php if (!$imp): ?>
<div class="page-head">
    <div>
        <h2><?= e($titulo) ?></h2>
        <p>
            <?= e($subtitulo) ?>
            <?php if (!empty($planilla['contabilizada'])): ?>
                · <span class="badge badge-soft-success"><i class="bi bi-check2-all me-1"></i>Contabilizada en Gastos</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('planilla/excel', ['id' => $planilla['id_planilla']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
        <a href="<?= e(url('planilla/imprimir', ['id' => $planilla['id_planilla']])) ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir / PDF</a>
        <?php if ($planilla['estado'] === 'BORRADOR' && can('planillas.aprobar')): ?>
            <form method="post" action="<?= e(url('planilla/aprobar')) ?>" data-confirm="Al aprobar, la planilla quedará bloqueada y su costo total (<?= e(money($costoEmpresa)) ?>) se registrará automáticamente en Ingresos y gastos. ¿Continuar?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $planilla['id_planilla'] ?>">
                <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2-circle me-1"></i>Aprobar y contabilizar</button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('planilla/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><div class="kpi py-2 px-3"><div class="label">Salarios brutos</div><div class="fs-5 fw-bold"><?= money($tot['sal']) ?></div></div></div>
    <?php if ($hayAgui): ?>
        <div class="col-6 col-lg-3"><div class="kpi py-2 px-3"><div class="label">Aguinaldo (diciembre)</div><div class="fs-5 fw-bold text-primary"><?= money($tot['agui']) ?></div><div class="hint">15/19/21 días · exento hasta $1,500</div></div></div>
    <?php elseif ($hayQ25): ?>
        <div class="col-6 col-lg-3"><div class="kpi py-2 px-3"><div class="label">Quincena 25 (enero)</div><div class="fs-5 fw-bold text-cyan"><?= money($tot['q25']) ?></div><div class="hint">50% salarios ≤ $1,500 · sin descuentos</div></div></div>
    <?php else: ?>
        <div class="col-6 col-lg-3"><div class="kpi py-2 px-3"><div class="label">Deducciones laborales</div><div class="fs-5 fw-bold text-danger"><?= money($tot['isss_l'] + $tot['afp_l'] + $tot['renta']) ?></div></div></div>
    <?php endif; ?>
    <div class="col-6 col-lg-3"><div class="kpi py-2 px-3"><div class="label">Líquido a pagar</div><div class="fs-5 fw-bold text-success"><?= money($tot['liq']) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="kpi primary py-2 px-3"><div class="label">Costo total empresa</div><div class="fs-5 fw-bold"><?= money($costoEmpresa) ?></div><div class="hint">Incluye aportes patronales</div></div></div>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover table-fin">
            <thead>
            <tr>
                <th>Empleado</th><th>DUI</th><th class="num">Salario</th>
                <?php if ($hayAgui): ?><th class="num">Aguinaldo</th><?php endif; ?>
                <?php if ($hayQ25): ?><th class="num">Quincena 25</th><?php endif; ?>
                <th class="num">ISSS (3%)</th><th class="num">AFP (7.25%)</th><th class="num">Renta</th>
                <th class="num">Líquido</th>
                <th class="num">ISSS Pat.</th><th class="num">AFP Pat.</th><th class="num">INSAFORP</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($detalle as $d): ?>
                <tr>
                    <td>
                        <div class="fw-medium"><?= e($d['apellidos'] . ', ' . $d['nombres']) ?></div>
                        <small class="text-muted"><?= e($d['cargo']) ?> · Ingreso <?= fecha($d['fecha_ingreso']) ?></small>
                    </td>
                    <td class="small"><?= e($d['dui']) ?></td>
                    <td class="num"><?= money($d['salario']) ?></td>
                    <?php if ($hayAgui): ?><td class="num text-primary fw-semibold"><?= money($d['aguinaldo']) ?></td><?php endif; ?>
                    <?php if ($hayQ25): ?><td class="num text-cyan fw-semibold"><?= (float) $d['quincena25'] > 0 ? money($d['quincena25']) : '—' ?></td><?php endif; ?>
                    <td class="num text-danger"><?= money($d['isss_laboral']) ?></td>
                    <td class="num text-danger"><?= money($d['afp_laboral']) ?></td>
                    <td class="num text-danger"><?= money($d['renta']) ?></td>
                    <td class="num fw-bold text-success"><?= money($d['liquido']) ?></td>
                    <td class="num text-muted"><?= money($d['isss_patronal']) ?></td>
                    <td class="num text-muted"><?= money($d['afp_patronal']) ?></td>
                    <td class="num text-muted"><?= money($d['insaforp']) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="fin-total">
                <td colspan="2">TOTALES (<?= count($detalle) ?> empleados)</td>
                <td class="num"><?= money($tot['sal']) ?></td>
                <?php if ($hayAgui): ?><td class="num"><?= money($tot['agui']) ?></td><?php endif; ?>
                <?php if ($hayQ25): ?><td class="num"><?= money($tot['q25']) ?></td><?php endif; ?>
                <td class="num"><?= money($tot['isss_l']) ?></td>
                <td class="num"><?= money($tot['afp_l']) ?></td>
                <td class="num"><?= money($tot['renta']) ?></td>
                <td class="num text-success"><?= money($tot['liq']) ?></td>
                <td class="num"><?= money($tot['isss_p']) ?></td>
                <td class="num"><?= money($tot['afp_p']) ?></td>
                <td class="num"><?= money($tot['ins']) ?></td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3 small text-muted d-flex flex-wrap justify-content-between gap-2">
    <span>Costo total para la empresa (Salarios + Extras de ley + Aportes patronales): <strong><?= money($costoEmpresa) ?></strong></span>
    <?php if (!$imp && !empty($planilla['contabilizada']) && can('transacciones.ver')): ?>
        <a href="<?= e(url('transaccion/index', ['tipo' => 'GASTO', 'q' => sprintf('PLAN-%04d-%02d', $planilla['anio'], $planilla['mes'])])) ?>" class="text-decoration-none">
            <i class="bi bi-arrow-right-circle me-1"></i>Ver movimientos contabilizados en Gastos
        </a>
    <?php endif; ?>
</div>
