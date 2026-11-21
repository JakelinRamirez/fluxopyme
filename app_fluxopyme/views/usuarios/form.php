<?php /** @var array $item @var array $roles @var array $empresas @var array $asignadas @var bool $esNuevo @var bool $esGlobal */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2></div>
    <a href="<?= e(url('usuario/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:740px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'usuario/guardar' : 'usuario/actualizar')) ?>">
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_usuario'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nombre completo *</label><input type="text" name="nombre" maxlength="120" class="form-control<?= err_class('nombre') ?>" value="<?= e(old('nombre', $item['nombre'] ?? '')) ?>" required><?= err('nombre') ?></div>
                <div class="col-md-6"><label class="form-label">Correo electrónico *</label><input type="email" name="email" maxlength="150" class="form-control<?= err_class('email') ?>" value="<?= e(old('email', $item['email'] ?? '')) ?>" required><?= err('email') ?></div>
                <div class="col-md-6">
                    <label class="form-label">Rol *</label>
                    <select name="id_rol" class="form-select<?= err_class('id_rol') ?>">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id_rol'] ?>"<?= selected(old('id_rol', $item['id_rol'] ?? ''), $r['id_rol']) ?>><?= e($r['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= err('id_rol') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contraseña <?= $esNuevo ? '*' : '(dejar vacío para no cambiar)' ?></label>
                    <input type="password" name="password" class="form-control<?= err_class('password') ?>" <?= $esNuevo ? 'required' : '' ?>>
                    <div class="form-text">Mínimo 8 caracteres, letras y números.</div>
                    <?= err('password') ?>
                </div>
                <?php if ($esGlobal): ?>
                <div class="col-12">
                    <label class="form-label">Empresas autorizadas</label>
                    <div class="border rounded p-2" style="border-color:var(--fx-border)!important">
                        <?php foreach ($empresas as $emp): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="empresas[]" value="<?= (int) $emp['id_empresa'] ?>" id="emp<?= (int) $emp['id_empresa'] ?>"<?= checked(in_array((int) $emp['id_empresa'], $asignadas, true)) ?>>
                                <label class="form-check-label" for="emp<?= (int) $emp['id_empresa'] ?>"><?= e($emp['nombre_comercial']) ?> <span class="text-muted small">(<?= e($emp['nit']) ?>)</span></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info small mb-0">
                        <i class="bi bi-building me-1"></i>Este usuario quedará vinculado exclusivamente a <strong><?= e(Auth::empresa()['nombre_comercial'] ?? '') ?></strong>.
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar usuario</button>
                <a href="<?= e(url('usuario/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
