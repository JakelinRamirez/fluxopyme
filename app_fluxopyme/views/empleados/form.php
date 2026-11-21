<?php /** @var array $item @var bool $esNuevo */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2></div>
    <a href="<?= e(url('empleado/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:780px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'empleado/guardar' : 'empleado/actualizar')) ?>">
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_empleado'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nombres *</label><input type="text" name="nombres" maxlength="80" class="form-control<?= err_class('nombres') ?>" value="<?= e(old('nombres', $item['nombres'] ?? '')) ?>" required><?= err('nombres') ?></div>
                <div class="col-md-6"><label class="form-label">Apellidos *</label><input type="text" name="apellidos" maxlength="80" class="form-control<?= err_class('apellidos') ?>" value="<?= e(old('apellidos', $item['apellidos'] ?? '')) ?>" required><?= err('apellidos') ?></div>
                <div class="col-md-4"><label class="form-label">DUI *</label><input type="text" name="dui" data-mask="00000000-0" placeholder="00000000-0" class="form-control<?= err_class('dui') ?>" value="<?= e(old('dui', $item['dui'] ?? '')) ?>" required><?= err('dui') ?></div>
                <div class="col-md-4"><label class="form-label">N° ISSS</label><input type="text" name="numero_isss" maxlength="9" class="form-control" value="<?= e(old('numero_isss', $item['numero_isss'] ?? '')) ?>"></div>
                <div class="col-md-4"><label class="form-label">NUP (AFP)</label><input type="text" name="nup_afp" maxlength="12" class="form-control" value="<?= e(old('nup_afp', $item['nup_afp'] ?? '')) ?>"></div>
                <div class="col-md-5"><label class="form-label">Cargo *</label><input type="text" name="cargo" maxlength="80" class="form-control<?= err_class('cargo') ?>" value="<?= e(old('cargo', $item['cargo'] ?? '')) ?>" required><?= err('cargo') ?></div>
                <div class="col-md-4">
                    <label class="form-label">Departamento *</label>
                    <select name="departamento" class="form-select">
                        <?php foreach (Empleado::DEPARTAMENTOS as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= selected(old('departamento', $item['departamento'] ?? ''), $k) ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Salario mensual (US$) *</label><input type="number" step="0.01" min="0.01" name="salario_base" class="form-control<?= err_class('salario_base') ?>" value="<?= e(old('salario_base', $item['salario_base'] ?? '')) ?>" required><?= err('salario_base') ?></div>
                <div class="col-md-4"><label class="form-label">Fecha de ingreso *</label><input type="date" name="fecha_ingreso" class="form-control<?= err_class('fecha_ingreso') ?>" value="<?= e(old('fecha_ingreso', $item['fecha_ingreso'] ?? date('Y-m-d'))) ?>" required><?= err('fecha_ingreso') ?></div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar empleado</button>
                <a href="<?= e(url('empleado/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
