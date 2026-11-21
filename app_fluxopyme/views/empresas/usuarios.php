<?php /** @var array $empresa @var array $usuarios @var array $asignados */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><p>Seleccione los usuarios autorizados para operar con esta empresa (los Administradores acceden a todas).</p></div>
    <a href="<?= e(url('empresa/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:680px">
    <div class="card-body">
        <form method="post" action="<?= e(url('empresa/guardarUsuarios')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $empresa['id_empresa'] ?>">
            <?php foreach ($usuarios as $u): ?>
                <div class="form-check py-2 border-bottom">
                    <input class="form-check-input" type="checkbox" name="usuarios[]" value="<?= (int) $u['id_usuario'] ?>" id="u<?= (int) $u['id_usuario'] ?>"<?= checked(in_array((int) $u['id_usuario'], $asignados, true)) ?>>
                    <label class="form-check-label" for="u<?= (int) $u['id_usuario'] ?>">
                        <strong><?= e($u['nombre']) ?></strong> <span class="badge badge-soft-primary ms-1"><?= e($u['rol']) ?></span>
                        <div class="small text-muted"><?= e($u['email']) ?></div>
                    </label>
                </div>
            <?php endforeach; ?>
            <div class="mt-3"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Guardar asignaciones</button></div>
        </form>
    </div>
</div>
