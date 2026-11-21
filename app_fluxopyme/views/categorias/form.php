<?php /** @var array $item @var array $cuentas @var bool $esNuevo */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2></div>
    <a href="<?= e(url('categoria/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:680px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'categoria/guardar' : 'categoria/actualizar')) ?>">
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_categoria'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="nombre" maxlength="100" class="form-control<?= err_class('nombre') ?>" value="<?= e(old('nombre', $item['nombre'] ?? '')) ?>" required>
                    <?= err('nombre') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo *</label>
                    <select name="tipo" class="form-select<?= err_class('tipo') ?>">
                        <option value="INGRESO"<?= selected(old('tipo', $item['tipo'] ?? ''), 'INGRESO') ?>>Ingreso</option>
                        <option value="GASTO"<?= selected(old('tipo', $item['tipo'] ?? ''), 'GASTO') ?>>Gasto</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Cuenta contable asociada (para consolidación de Estado de Resultados)</label>
                    <select name="id_cuenta" class="form-select<?= err_class('id_cuenta') ?>">
                        <option value="">— Sin vincular —</option>
                        <?php foreach ($cuentas as $cta): ?>
                            <option value="<?= (int) $cta['id_cuenta'] ?>"<?= selected(old('id_cuenta', $item['id_cuenta'] ?? ''), $cta['id_cuenta']) ?>>
                                <?= e($cta['codigo']) ?> · <?= e($cta['nombre']) ?> (Grupo <?= (int) $cta['grupo'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= err('id_cuenta') ?>
                </div>
                <div class="col-12">
                    <label class="form-label">Descripción</label>
                    <input type="text" name="descripcion" maxlength="255" class="form-control" value="<?= e(old('descripcion', $item['descripcion'] ?? '')) ?>">
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar</button>
                <a href="<?= e(url('categoria/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
