<?php /** @var array $presupuesto @var array $cuentas @var array $matriz */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><p>Ingrese montos mensuales por cuenta (o use "Repartir anual" para dividir un monto en 12 meses).</p></div>
    <a href="<?= e(url('presupuesto/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>

<form method="post" action="<?= e(url('presupuesto/guardar')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $presupuesto['id_presupuesto'] ?>">
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                <tr>
                    <th style="min-width:220px">Cuenta</th>
                    <th style="min-width:110px">Repartir anual</th>
                    <?php for ($m = 1; $m <= 12; $m++): ?><th class="num" style="min-width:90px"><?= mes_corto($m) ?></th><?php endfor; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cuentas as $c): $idC = (int) $c['id_cuenta']; ?>
                    <tr>
                        <td><span class="codigo"><?= e($c['codigo']) ?></span> <span class="small"><?= e($c['nombre']) ?></span></td>
                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-end repartir" data-cuenta="<?= $idC ?>" placeholder="Anual"></td>
                        <?php for ($m = 1; $m <= 12; $m++): $v = $matriz[$idC][$m] ?? 0.0; ?>
                            <td>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end mes-c<?= $idC ?>"
                                       name="m[<?= $idC ?>][<?= $m ?>]" value="<?= number_format((float) $v, 2, '.', '') ?>">
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="<?= e(url('presupuesto/index')) ?>" class="btn btn-outline-secondary btn-sm">Cancelar</a>
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-save me-1"></i>Guardar presupuesto</button>
        </div>
    </div>
</form>
<script>
document.querySelectorAll('.repartir').forEach(function (inp) {
    inp.addEventListener('change', function () {
        var total = parseFloat(inp.value) || 0;
        var cuota = (total / 12).toFixed(2);
        document.querySelectorAll('.mes-c' + inp.dataset.cuenta).forEach(function (m) { m.value = cuota; });
    });
});
</script>
