<?php /** @var array $usuario @var array $empresas */ ?>
<div class="page-head">
    <div><h2>Mi perfil</h2><p>Datos de su cuenta y cambio de contraseña.</p></div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><span class="card-title">Información de la cuenta</span></div>
            <div class="card-body">
                <dl class="row small mb-3">
                    <dt class="col-4 text-muted">Nombre</dt><dd class="col-8 fw-semibold"><?= e($usuario['nombre']) ?></dd>
                    <dt class="col-4 text-muted">Correo</dt><dd class="col-8"><?= e($usuario['email']) ?></dd>
                    <dt class="col-4 text-muted">Rol</dt><dd class="col-8"><span class="badge badge-soft-primary"><?= e($usuario['rol']) ?></span></dd>
                    <dt class="col-4 text-muted">Último acceso</dt><dd class="col-8"><?= fecha($usuario['ultimo_acceso'], true) ?></dd>
                </dl>
                <div class="fw-semibold small mb-2">Empresas autorizadas (<?= count($empresas) ?>)</div>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($empresas as $emp): ?>
                        <span class="badge badge-soft-secondary"><?= e($emp['nombre_comercial']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><span class="card-title">Cambiar contraseña</span></div>
            <div class="card-body">
                <form method="post" action="<?= e(url('perfil/cambiarPassword')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Contraseña actual *</label>
                        <input type="password" name="password_actual" class="form-control<?= err_class('password_actual') ?>" required>
                        <?= err('password_actual') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nueva contraseña *</label>
                        <input type="password" name="password_nueva" class="form-control<?= err_class('password_nueva') ?>" required>
                        <div class="form-text">Mínimo 8 caracteres, debe incluir letras y números.</div>
                        <?= err('password_nueva') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirmar nueva contraseña *</label>
                        <input type="password" name="password_confirmacion" class="form-control<?= err_class('password_confirmacion') ?>" required>
                        <?= err('password_confirmacion') ?>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-key me-1"></i>Actualizar contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>
