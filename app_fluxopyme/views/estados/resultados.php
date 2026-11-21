<?php /** @var array $periodos @var ?array $periodo @var ?array $er */ $imp = !empty($impresion); ?>
<?php if (!$imp): ?>
<div class="page-head">
    <div><h2>Estado de Resultados</h2><p>Cálculo escalonado conforme a NIIF para las PYMES y normativa salvadoreña (Reserva legal e ISR).</p></div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= e(BASE_URL . '/index.php') ?>">
            <input type="hidden" name="r" value="resultados/index">
            <select name="periodo" class="form-select form-select-sm" data-autosubmit>
                <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>"<?= selected($p['id_periodo'], $periodo['id_periodo'] ?? '') ?>>Año <?= (int) $p['anio'] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($periodo): ?>
            <a href="<?= e(url('resultados/excel', ['periodo' => $periodo['id_periodo']])) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel (.xlsx)</a>
            <a href="<?= e(url('resultados/imprimir', ['periodo' => $periodo['id_periodo']])) ?>" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir / PDF</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($er && $er['tiene_datos']): ?>
    <?php if (!$imp): ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="kpi primary"><div class="label">Ventas netas</div><div class="value"><?= money($er['ventas_netas']) ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><div class="label">Utilidad bruta</div><div class="value"><?= money($er['utilidad_bruta']) ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><div class="label">Utilidad operativa</div><div class="value"><?= money($er['utilidad_operativa']) ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><div class="label">Utilidad neta</div><div class="value <?= signo_class($er['utilidad_neta']) ?>"><?= money($er['utilidad_neta']) ?></div></div></div>
    </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="<?= $imp ? 'col-12' : 'col-lg-7' ?>">
            <div class="card">
                <div class="card-header"><span class="card-title">Estado de Resultados Integral · <?= (int) $periodo['anio'] ?></span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Concepto</th><th class="num">Monto (US$)</th><th class="num">% Ventas</th></tr></thead>
                        <tbody>
                        <?php $v = $er['ventas_netas'];
                        $lineas = [
                            ['Ventas netas', $er['ventas_netas'], 'fin-row-2'],
                            ['(-) Costo de ventas', -$er['costo_ventas'], ''],
                            ['(=) UTILIDAD BRUTA', $er['utilidad_bruta'], 'fin-highlight'],
                            ['(-) Gastos de operación (Administración y Venta)', -$er['gastos_operacion'], ''],
                            ['(=) UTILIDAD OPERATIVA', $er['utilidad_operativa'], 'fin-highlight'],
                            ['(+) Otros ingresos', $er['otros_ingresos'], ''],
                            ['(-) Gastos financieros y otros', -$er['gastos_otros'], ''],
                            ['(=) UTILIDAD ANTES DE IMPUESTOS', $er['utilidad_antes_impuestos'], 'fin-highlight'],
                            ['(-) Reserva legal (7% Cód. Comercio art. 123)', -$er['reserva_legal'], ''],
                            ['(-) Impuesto sobre la Renta (' . num($er['tasa_isr'], 0) . '% LISR art. 41)', -$er['isr'], ''],
                            ['(=) UTILIDAD NETA DEL EJERCICIO', $er['utilidad_neta'], 'fin-total'],
                        ];
                        foreach ($lineas as [$nom, $val, $cls]): ?>
                            <tr class="<?= $cls ?>">
                                <td><?= e($nom) ?></td>
                                <td class="num"><?= money($val) ?></td>
                                <td class="num text-muted"><?= abs($v) > 0 ? pct(($val / $v) * 100) : 'N/D' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="<?= $imp ? 'col-12 mt-3' : 'col-lg-5' ?>">
            <div class="card">
                <div class="card-header"><span class="card-title">Desglose por cuentas (Grupos 4 y 5)</span></div>
                <div class="table-responsive">
                    <table class="table table-sm table-fin">
                        <thead><tr><th>Cuenta</th><th class="num">Saldo (US$)</th></tr></thead>
                        <tbody>
                        <?php foreach ($er['filas'] as $f): if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue; ?>
                            <tr class="fin-row-<?= min(5, $f['nivel']) ?>">
                                <td><span class="codigo me-1"><?= e($f['codigo']) ?></span> <?= e($f['nombre']) ?></td>
                                <td class="num"><?= money($f['monto']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card"><div class="card-body text-center py-5 text-muted">No hay saldos de resultados para este período. <a href="<?= e(url('saldo/index')) ?>">Capturar o consolidar saldos</a>.</div></div>
<?php endif; ?>
