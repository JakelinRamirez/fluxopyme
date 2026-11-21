<?php /** @var array $planillas */ ?>
<div class="page-head">
    <div><h2>Planillas de sueldo</h2><p>ISSS, AFP, Renta (D.L. N.° 10), INSAFORP, <strong>Aguinaldo en diciembre</strong> y <strong>Quincena 25 en enero</strong>.</p></div>
</div>

<div class="alert alert-info small mb-3">
    <i class="bi bi-info-circle-fill me-2"></i>
    <strong>Prestaciones automáticas de El Salvador:</strong>
    Al generar la planilla de <strong>Diciembre</strong> se calcula el <strong>Aguinaldo</strong> según antigüedad (15, 19 o 21 días o proporcional, exento de ISSS/AFP y exento de Renta hasta $1,500).
    Al generar <strong>Enero</strong> se calcula la <strong>Quincena 25</strong> (50% del salario nominal para sueldos ≤ $1,500, libre de deducciones, D.L. N.° 499).
    Al <strong>aprobar</strong> una planilla, el costo total se registra automáticamente en <em>Ingresos y gastos</em>.
</div>

<?php if (can('planillas.gestionar')): ?>
<form class="filter-bar row g-2 align-items-end" method="post" action="<?= e(url('planilla/generar')) ?>">
    <?= csrf_field() ?>
    <div class="col-6 col-md-3">
        <label class="form-label">Año</label>
        <input type="number" name="anio" min="2020" max="2035" class="form-control form-control-sm" value="<?= (int) date('Y') ?>">
    </div>
    <div class="col-6 col-md-5">
        <label class="form-label">Mes</label>
        <select name="mes" class="form-select form-select-sm">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>"<?= selected($m, (int) date('n')) ?>>
                    <?= e(mes_nombre($m)) ?><?= $m === 1 ? ' (incluye Quincena 25)' : ($m === 12 ? ' (incluye Aguinaldo)' : '') ?>
                </option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-md-4 d-grid">
        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-calculator me-1"></i>Generar planilla del mes</button>
    </div>
</form>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle table-fin">
            <thead>
            <tr>
                <th>Período</th><th>Estado</th><th class="num">Empleados</th>
                <th class="num">Salarios</th><th class="num">Extras de ley</th>
                <th class="num">Líquido a pagar</th><th class="num">Aportes pat.</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($planillas): foreach ($planillas as $p):
                $extras = (float) $p['total_aguinaldo'] + (float) $p['total_quincena25']; ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e(mes_nombre((int) $p['mes'])) ?> <?= (int) $p['anio'] ?></div>
                        <?php if ((float) $p['total_aguinaldo'] > 0): ?><span class="badge badge-soft-primary">Aguinaldo</span><?php endif; ?>
                        <?php if ((float) $p['total_quincena25'] > 0): ?><span class="badge badge-soft-info">Quincena 25</span><?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $p['estado'] === 'APROBADA' ? 'badge-soft-success' : 'badge-soft-warning' ?>"><?= e($p['estado']) ?></span>
                        <?php if (!empty($p['contabilizada'])): ?><div class="small text-success mt-1"><i class="bi bi-check2-all"></i> En gastos</div><?php endif; ?>
                    </td>
                    <td class="num"><?= (int) $p['empleados'] ?></td>
                    <td class="num"><?= money($p['total_salario']) ?></td>
                    <td class="num <?= $extras > 0 ? 'text-cyan fw-semibold' : 'text-muted' ?>"><?= $extras > 0 ? money($extras) : '—' ?></td>
                    <td class="num fw-bold text-primary"><?= money($p['total_liquido']) ?></td>
                    <td class="num"><?= money($p['total_patronal']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('planilla/ver', ['id' => $p['id_planilla']])) ?>" class="btn btn-sm btn-primary"><i class="bi bi-eye me-1"></i>Detalle</a>
                        <?php if ($p['estado'] === 'BORRADOR' && can('planillas.gestionar')): ?>
                            <form method="post" action="<?= e(url('planilla/eliminar')) ?>" class="d-inline" data-confirm="¿Eliminar este borrador de planilla?">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id_planilla'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No hay planillas generadas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
