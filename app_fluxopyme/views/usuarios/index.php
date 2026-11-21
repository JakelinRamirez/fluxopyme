<?php /** @var array $usuarios @var string $q @var bool $esGlobal */ ?>
<div class="page-head">
    <div>
        <h2><?= e($titulo) ?></h2>
        <p><?= e($subtitulo ?? 'Cuentas registradas, roles asignados y control de acceso.') ?></p>
    </div>
    <a href="<?= e(url('usuario/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Nuevo usuario</a>
</div>

<form class="filter-bar row g-2" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="usuario/index">
    <div class="col-md-10"><input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar por nombre, correo o rol…" value="<?= e($q) ?>"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm" type="submit">Buscar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>Usuario</th><th>Rol</th>
                <?php if ($esGlobal): ?><th class="num">Empresas</th><?php endif; ?>
                <th>Último acceso</th><th>Estado</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($usuarios): foreach ($usuarios as $u):
                $puedeEditar = $esGlobal || (!in_array((int) $u['id_rol'], [1, 2], true)); ?>
                <tr>
                    <td><div class="fw-semibold"><?= e($u['nombre']) ?></div><small class="text-muted"><?= e($u['email']) ?></small></td>
                    <td><span class="badge badge-soft-primary"><?= e($u['rol']) ?></span></td>
                    <?php if ($esGlobal): ?><td class="num"><?= (int) $u['id_rol'] === 1 ? 'Todas' : (int) $u['empresas_asignadas'] ?></td><?php endif; ?>
                    <td class="small text-muted"><?= fecha($u['ultimo_acceso'], true) ?></td>
                    <td><span class="badge <?= $u['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $u['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if ($puedeEditar): ?>
                            <a href="<?= e(url('usuario/editar', ['id' => $u['id_usuario']])) ?>" class="btn btn-sm btn-soft" title="Editar"><i class="bi bi-pencil"></i></a>
                            <?php if ((int) $u['id_usuario'] !== Auth::id()): ?>
                                <form method="post" action="<?= e(url('usuario/cambiarEstado')) ?>" class="d-inline">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id_usuario'] ?>">
                                    <button class="btn btn-sm btn-outline-secondary" title="<?= $u['estado'] ? 'Desactivar' : 'Activar' ?>"><i class="bi <?= $u['estado'] ? 'bi-pause' : 'bi-play' ?>"></i></button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-soft-secondary">Administrador</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= $esGlobal ? 6 : 5 ?>" class="text-center text-muted py-4">No hay usuarios registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
