<?php /** @var array $categorias @var string $tipo */ ?>
<div class="page-head">
    <div><h2>Categorías financieras</h2><p>Vinculadas al catálogo de cuentas (4.* Ingresos, 5.* Costos y Gastos).</p></div>
    <?php if (can('categorias.gestionar')): ?>
        <a href="<?= e(url('categoria/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nueva categoría</a>
    <?php endif; ?>
</div>

<div class="mb-3 d-flex gap-2">
    <a href="<?= e(url('categoria/index')) ?>" class="btn btn-sm <?= $tipo === '' ? 'btn-primary' : 'btn-soft' ?>">Todas</a>
    <a href="<?= e(url('categoria/index', ['tipo' => 'INGRESO'])) ?>" class="btn btn-sm <?= $tipo === 'INGRESO' ? 'btn-primary' : 'btn-soft' ?>">Ingresos</a>
    <a href="<?= e(url('categoria/index', ['tipo' => 'GASTO'])) ?>" class="btn btn-sm <?= $tipo === 'GASTO' ? 'btn-primary' : 'btn-soft' ?>">Gastos</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nombre</th><th>Tipo</th><th>Cuenta contable</th><th class="num">Movimientos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td class="fw-medium"><?= e($c['nombre']) ?><?php if ($c['descripcion']): ?><div class="small text-muted"><?= e($c['descripcion']) ?></div><?php endif; ?></td>
                    <td><span class="badge <?= $c['tipo'] === 'INGRESO' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e($c['tipo']) ?></span></td>
                    <td><?= $c['cuenta_codigo'] ? '<span class="codigo">' . e($c['cuenta_codigo']) . '</span> ' . e($c['cuenta_nombre']) : '<span class="text-muted">Sin vincular</span>' ?></td>
                    <td class="num"><?= (int) $c['usos'] ?></td>
                    <td><span class="badge <?= $c['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $c['estado'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if (can('categorias.gestionar')): ?>
                            <a href="<?= e(url('categoria/editar', ['id' => $c['id_categoria']])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(url('categoria/cambiarEstado')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id_categoria'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" title="<?= $c['estado'] ? 'Desactivar' : 'Activar' ?>"><i class="bi <?= $c['estado'] ? 'bi-pause' : 'bi-play' ?>"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
