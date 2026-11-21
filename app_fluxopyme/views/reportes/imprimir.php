<?php /** @var array $resumen @var array $porCategoria @var array $movimientos */ ?>
<div class="row g-2 mb-3">
    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Ingresos totales</div><div class="fw-bold"><?= money($resumen['ingresos']) ?></div></div></div>
    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Gastos totales</div><div class="fw-bold"><?= money($resumen['gastos']) ?></div></div></div>
    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">Resultado</div><div class="fw-bold"><?= money($resumen['resultado']) ?></div></div></div>
    <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">% Gastos / Ingresos</div><div class="fw-bold"><?= pct($resumen['porcentaje_gastos']) ?></div></div></div>
</div>
<h6 class="fw-bold mt-3">Resumen por categoría</h6>
<table class="table table-sm table-bordered mb-4">
    <thead><tr><th>Categoría</th><th>Tipo</th><th class="num">Movimientos</th><th class="num">Total (US$)</th></tr></thead>
    <tbody>
    <?php foreach ($porCategoria as $c): ?>
        <tr><td><?= e($c['nombre']) ?></td><td><?= e($c['tipo']) ?></td><td class="num"><?= (int) $c['movimientos'] ?></td><td class="num"><?= money($c['total']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<h6 class="fw-bold">Detalle de movimientos</h6>
<table class="table table-sm table-bordered">
    <thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Comprobante</th><th class="num">Monto</th></tr></thead>
    <tbody>
    <?php foreach ($movimientos as $m): ?>
        <tr><td><?= fecha($m['fecha']) ?></td><td><?= e($m['tipo']) ?></td><td><?= e($m['categoria']) ?></td><td><?= e($m['concepto']) ?></td><td><?= e($m['tipo_comprobante'] . ' ' . ($m['numero_comprobante'] ?? '')) ?></td><td class="num"><?= money($m['monto']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
