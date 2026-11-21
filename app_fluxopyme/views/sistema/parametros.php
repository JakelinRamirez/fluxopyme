<?php /** @var array $parametros @var array $tablaRenta */ ?>
<div class="page-head">
    <div><h2>Parámetros legales (El Salvador)</h2><p>Tasas y topes vigentes usados en el Estado de Resultados, planillas y análisis.</p></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="<?= e(url('sistema/guardarParametros')) ?>">
            <?= csrf_field() ?>
            <div class="card">
                <div class="card-header"><span class="card-title">Parámetros editables</span></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Parámetro</th><th>Base legal</th><th class="num" style="width:140px">Valor</th></tr></thead>
                        <tbody>
                        <?php foreach ($parametros as $p): ?>
                            <tr>
                                <td><div class="fw-medium small"><?= e($p['descripcion']) ?></div><code class="small"><?= e($p['clave']) ?></code></td>
                                <td class="small text-muted"><?= e($p['base_legal'] ?? '—') ?></td>
                                <td class="num"><input type="number" step="0.01" min="0" name="p[<?= e($p['clave']) ?>]" class="form-control form-control-sm text-end" value="<?= e($p['valor']) ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-end">
                    <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-save me-1"></i>Guardar parámetros</button>
                </div>
            </div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><span class="card-title">Tabla de retención de renta mensual (Decreto N.° 10)</span></div>
            <div class="table-responsive">
                <table class="table table-sm table-fin">
                    <thead><tr><th>Tramo</th><th class="num">Desde</th><th class="num">Hasta</th><th class="num">%</th><th class="num">Exceso</th><th class="num">Cuota fija</th></tr></thead>
                    <tbody>
                    <?php foreach ($tablaRenta as $t): ?>
                        <tr>
                            <td class="fw-bold">Tramo <?= (int) $t['tramo'] ?></td>
                            <td class="num"><?= money($t['desde']) ?></td>
                            <td class="num"><?= $t['hasta'] !== null ? money($t['hasta']) : 'En adelante' ?></td>
                            <td class="num"><?= num($t['porcentaje'], 0) ?>%</td>
                            <td class="num"><?= money($t['sobre_exceso']) ?></td>
                            <td class="num"><?= money($t['cuota_fija']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body small text-muted">Se aplica sobre el salario gravado: <code>Salario − ISSS − AFP</code>.</div>
        </div>
    </div>
</div>
