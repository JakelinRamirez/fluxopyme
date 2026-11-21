<?php /** @var array $empleados @var string $q @var int $totalActivos @var float $masaSalarial */ ?>
<div class="page-head">
    <div><h2>Empleados</h2><p><?= $totalActivos ?> activos · Masa salarial mensual: <strong><?= money($masaSalarial) ?></strong></p></div>
    <?php if (can('empleados.gestionar')): ?>
        <a href="<?= e(url('empleado/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Nuevo empleado</a>
    <?php endif; ?>
</div>

<form class="filter-bar row g-2" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="empleado/index">
    <div class="col-md-10"><input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar por nombre, DUI o cargo…" value="<?= e($q) ?>"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-search me-1"></i>Buscar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nombre</th><th>DUI</th><th>Cargo / Depto.</th><th>ISSS / AFP</th><th class="num">Salario base</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if ($empleados): foreach ($empleados as $e): ?>
                <tr>
                    <td class="fw-medium"><?= e($e['apellidos'] . ', ' . $e['nombres']) ?><div class="small text-muted">Ingreso: <?= fecha($e['fecha_ingreso']) ?></div></td>
                    <td><code><?= e($e['dui']) ?></code></td>
                    <td><?= e($e['cargo']) ?><div class="small text-muted"><?= e(Empleado::DEPARTAMENTOS[$e['departamento']] ?? $e['departamento']) ?></div></td>
                    <td class="small text-muted">ISSS: <?= e($e['numero_isss'] ?? '—') ?><br>AFP: <?= e($e['nup_afp'] ?? '—') ?></td>
                    <td class="num fw-semibold"><?= money($e['salario_base']) ?></td>
                    <td><span class="badge <?= $e['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $e['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if (can('empleados.gestionar')): ?>
                            <a href="<?= e(url('empleado/editar', ['id' => $e['id_empleado']])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(url('empleado/cambiarEstado')) ?>" class="d-inline">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $e['id_empleado'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" title="<?= $e['estado'] ? 'Desactivar' : 'Activar' ?>"><i class="bi <?= $e['estado'] ? 'bi-pause' : 'bi-play' ?>"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay empleados registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
