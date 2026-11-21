<?php /** @var array $roles */ ?>
<div class="page-head">
    <div><h2>Roles y permisos</h2><p>Matriz de autorización granular por módulo y acción.</p></div>
    <a href="<?= e(url('rol/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nuevo rol</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Rol</th><th>Descripción</th><th class="num">Permisos</th><th class="num">Usuarios</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($roles as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['nombre']) ?> <?php if ($r['es_sistema']): ?><span class="badge badge-soft-primary ms-1">Base</span><?php endif; ?></td>
                    <td class="small text-muted"><?= e($r['descripcion'] ?? '—') ?></td>
                    <td class="num"><span class="badge badge-soft-info"><?= (int) $r['permisos'] ?></span></td>
                    <td class="num"><?= (int) $r['usuarios'] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('rol/editar', ['id' => $r['id_rol']])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-shield-check me-1"></i>Permisos</a>
                        <?php if (!$r['es_sistema'] && (int) $r['usuarios'] === 0): ?>
                            <form method="post" action="<?= e(url('rol/eliminar')) ?>" class="d-inline" data-confirm="¿Eliminar el rol <?= e($r['nombre']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id_rol'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
