<?php /** @var array $presupuestos @var array $periodos */ ?>
<div class="page-head">
    <div><h2>Presupuestos</h2><p>Planificación por cuenta contable y seguimiento presupuesto vs. ejecución real.</p></div>
</div>

<?php if (can('presupuestos.gestionar')): ?>
<form class="filter-bar row g-2 align-items-end" method="post" action="<?= e(url('presupuesto/crear')) ?>">
    <?= csrf_field() ?>
    <div class="col-md-3">
        <label class="form-label">Período fiscal</label>
        <select name="id_periodo" class="form-select form-select-sm" required>
            <?php foreach ($periodos as $p): ?>
                <option value="<?= (int) $p['id_periodo'] ?>">Año <?= (int) $p['anio'] ?> (<?= e($p['estado']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombre del presupuesto</label>
        <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Ej. Presupuesto Maestro 2026" maxlength="120">
    </div>
    <div class="col-md-3 d-grid">
        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-plus-lg me-1"></i>Crear presupuesto</button>
    </div>
</form>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle table-fin">
            <thead><tr><th>Año</th><th>Nombre</th><th>Estado</th><th class="num">Ingresos pres.</th><th class="num">Gastos pres.</th><th class="num">Resultado esp.</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if ($presupuestos): foreach ($presupuestos as $pr): $res = (float) $pr['total_ingresos'] - (float) $pr['total_gastos']; ?>
                <tr>
                    <td class="fw-bold"><?= (int) $pr['anio'] ?></td>
                    <td><?= e($pr['nombre']) ?></td>
                    <td><span class="badge <?= $pr['estado'] === 'APROBADO' ? 'badge-soft-success' : 'badge-soft-warning' ?>"><?= e($pr['estado']) ?></span></td>
                    <td class="num text-success"><?= money($pr['total_ingresos']) ?></td>
                    <td class="num text-danger"><?= money($pr['total_gastos']) ?></td>
                    <td class="num fw-bold <?= signo_class($res) ?>"><?= money($res) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('presupuesto/comparativo', ['id' => $pr['id_presupuesto']])) ?>" class="btn btn-sm btn-primary"><i class="bi bi-bar-chart me-1"></i>vs. Real</a>
                        <?php if (can('presupuestos.gestionar')): ?>
                            <a href="<?= e(url('presupuesto/editar', ['id' => $pr['id_presupuesto']])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-pencil"></i></a>
                            <?php if ($pr['estado'] === 'BORRADOR'): ?>
                                <form method="post" action="<?= e(url('presupuesto/aprobar')) ?>" class="d-inline" data-confirm="¿Aprobar este presupuesto?">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $pr['id_presupuesto'] ?>">
                                    <button class="btn btn-sm btn-outline-success" title="Aprobar"><i class="bi bi-check-lg"></i></button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay presupuestos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
