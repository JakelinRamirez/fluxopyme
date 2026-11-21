<?php /** @var array $item @var array $modulos @var array $seleccionados @var bool $esNuevo */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2></div>
    <a href="<?= e(url('rol/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<form method="post" action="<?= e(url($esNuevo ? 'rol/guardar' : 'rol/actualizar')) ?>">
    <?= csrf_field() ?>
    <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_rol'] ?>"><?php endif; ?>
    <div class="card mb-3">
        <div class="card-body row g-3">
            <div class="col-md-5"><label class="form-label">Nombre del rol *</label><input type="text" name="nombre" maxlength="50" class="form-control<?= err_class('nombre') ?>" value="<?= e(old('nombre', $item['nombre'] ?? '')) ?>" required><?= err('nombre') ?></div>
            <div class="col-md-7"><label class="form-label">Descripción</label><input type="text" name="descripcion" maxlength="255" class="form-control" value="<?= e(old('descripcion', $item['descripcion'] ?? '')) ?>"></div>
        </div>
    </div>
    <div class="row g-3">
        <?php foreach ($modulos as $mod => $perms): ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-header py-2"><span class="card-title small"><?= e($mod) ?></span></div>
                    <div class="card-body py-2">
                        <?php foreach ($perms as $p): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permisos[]" value="<?= (int) $p['id_permiso'] ?>" id="p<?= (int) $p['id_permiso'] ?>"<?= checked(in_array((int) $p['id_permiso'], $seleccionados, true)) ?>>
                                <label class="form-check-label small" for="p<?= (int) $p['id_permiso'] ?>"><?= e($p['descripcion']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar rol y permisos</button>
        <a href="<?= e(url('rol/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
