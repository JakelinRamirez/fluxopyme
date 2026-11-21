<?php /** @var array $item @var array $padres @var bool $esNuevo */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2></div>
    <a href="<?= e(url('catalogo/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:720px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'catalogo/guardar' : 'catalogo/actualizar')) ?>">
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_cuenta'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Código contable *</label>
                    <input type="text" name="codigo" class="form-control<?= err_class('codigo') ?>" placeholder="Ej. 1.1.07" value="<?= e(old('codigo', $item['codigo'] ?? '')) ?>" required>
                    <?= err('codigo') ?>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nombre de la cuenta *</label>
                    <input type="text" name="nombre" maxlength="150" class="form-control<?= err_class('nombre') ?>" value="<?= e(old('nombre', $item['nombre'] ?? '')) ?>" required>
                    <?= err('nombre') ?>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Cuenta padre (agrupadora)</label>
                    <select name="id_padre" class="form-select<?= err_class('id_padre') ?>">
                        <option value="">— Nivel 1 (sin padre) o detectar por código —</option>
                        <?php foreach ($padres as $p): ?>
                            <option value="<?= (int) $p['id_cuenta'] ?>"<?= selected(old('id_padre', $item['id_padre'] ?? ''), $p['id_cuenta']) ?>>
                                <?= e($p['codigo']) ?> · <?= e($p['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= err('id_padre') ?>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Naturaleza *</label>
                    <select name="naturaleza" class="form-select">
                        <option value="DEUDORA"<?= selected(old('naturaleza', $item['naturaleza'] ?? ''), 'DEUDORA') ?>>Deudora</option>
                        <option value="ACREEDORA"<?= selected(old('naturaleza', $item['naturaleza'] ?? ''), 'ACREEDORA') ?>>Acreedora</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Rubro financiero (para estados y ratios)</label>
                    <select name="rubro" class="form-select">
                        <?php foreach (Cuenta::RUBROS as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= selected(old('rubro', $item['rubro'] ?? ''), $k) ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="acepta_movimiento" value="1" id="chkMov"<?= checked((int) old('acepta_movimiento', $item['acepta_movimiento'] ?? 1) === 1) ?>>
                        <label class="form-check-label" for="chkMov">Acepta saldos/movimientos (cuenta hoja)</label>
                        <?= err('acepta_movimiento') ?>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar cuenta</button>
                <a href="<?= e(url('catalogo/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
