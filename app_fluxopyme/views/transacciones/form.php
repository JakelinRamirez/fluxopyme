<?php
/** @var array $item @var array $categorias @var bool $esNuevo */
$tipoActual = old('tipo', $item['tipo'] ?? 'INGRESO');
?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><p>Complete los datos del comprobante y la categoría financiera.</p></div>
    <a href="<?= e(url('transaccion/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>

<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'transaccion/guardar' : 'transaccion/actualizar')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_transaccion'] ?>"><?php endif; ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tipo de movimiento *</label>
                    <select name="tipo" id="selTipo" class="form-select<?= err_class('tipo') ?>" required>
                        <option value="INGRESO"<?= selected($tipoActual, 'INGRESO') ?>>Ingreso</option>
                        <option value="GASTO"<?= selected($tipoActual, 'GASTO') ?>>Gasto</option>
                    </select>
                    <?= err('tipo') ?>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Categoría *</label>
                    <select name="id_categoria" id="selCat" class="form-select<?= err_class('id_categoria') ?>" required>
                        <option value="">Seleccione una categoría…</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int) $c['id_categoria'] ?>" data-tipo="<?= e($c['tipo']) ?>"<?= selected(old('id_categoria', $item['id_categoria'] ?? ''), $c['id_categoria']) ?>>
                                <?= e($c['nombre']) ?> <?= $c['cuenta_codigo'] ? '(' . e($c['cuenta_codigo']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= err('id_categoria') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Monto (US$) *</label>
                    <input type="number" step="0.01" min="0.01" name="monto" class="form-control<?= err_class('monto') ?>" value="<?= e(old('monto', $item['monto'] ?? '')) ?>" required>
                    <?= err('monto') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha *</label>
                    <input type="date" name="fecha" class="form-control<?= err_class('fecha') ?>" value="<?= e(old('fecha', $item['fecha'] ?? date('Y-m-d'))) ?>" required>
                    <?= err('fecha') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Método de pago *</label>
                    <select name="metodo_pago" class="form-select<?= err_class('metodo_pago') ?>">
                        <?php foreach (Transaccion::METODOS as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= selected(old('metodo_pago', $item['metodo_pago'] ?? 'EFECTIVO'), $k) ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Tipo de comprobante *</label>
                    <select name="tipo_comprobante" class="form-select">
                        <?php foreach (Transaccion::COMPROBANTES as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= selected(old('tipo_comprobante', $item['tipo_comprobante'] ?? 'FACTURA'), $k) ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Número de comprobante</label>
                    <input type="text" name="numero_comprobante" maxlength="40" class="form-control" placeholder="Ej. CCF-2026-0012" value="<?= e(old('numero_comprobante', $item['numero_comprobante'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Concepto / Descripción *</label>
                    <input type="text" name="concepto" maxlength="200" class="form-control<?= err_class('concepto') ?>" value="<?= e(old('concepto', $item['concepto'] ?? '')) ?>" required>
                    <?= err('concepto') ?>
                </div>
                <div class="col-12">
                    <label class="form-label">Observaciones</label>
                    <textarea name="observaciones" rows="2" class="form-control"><?= e(old('observaciones', $item['observaciones'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Guardar movimiento</button>
                <a href="<?= e(url('transaccion/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var tipo = document.getElementById('selTipo'), cat = document.getElementById('selCat');
    function filtrar() {
        var t = tipo.value;
        Array.from(cat.options).forEach(function (o) {
            if (!o.value) return;
            var ok = o.dataset.tipo === t;
            o.hidden = !ok;
            o.disabled = !ok;
            if (!ok && o.selected) cat.value = '';
        });
    }
    tipo.addEventListener('change', filtrar);
    filtrar();
})();
</script>
