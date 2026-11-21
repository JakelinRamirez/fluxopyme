<?php
/** @var array $items @var array $resumen @var array $categorias @var array $filtros @var Paginator $pag */
?>
<div class="page-head">
    <div>
        <h2>Ingresos y gastos</h2>
        <p>Filtre, consulte y administre los movimientos financieros de la empresa activa.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('transacciones.crear')): ?>
            <a href="<?= e(url('transaccion/crear', ['tipo' => 'INGRESO'])) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nuevo ingreso</a>
            <a href="<?= e(url('transaccion/crear', ['tipo' => 'GASTO'])) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-dash-lg me-1"></i>Nuevo gasto</a>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros -->
<form class="filter-bar row g-2 align-items-end" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="transaccion/index">
    <div class="col-6 col-md-2">
        <label class="form-label">Tipo</label>
        <select name="tipo" class="form-select form-select-sm">
            <option value="">Todos</option>
            <option value="INGRESO"<?= selected($filtros['tipo'], 'INGRESO') ?>>Ingresos</option>
            <option value="GASTO"<?= selected($filtros['tipo'], 'GASTO') ?>>Gastos</option>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label">Categoría</label>
        <select name="id_categoria" class="form-select form-select-sm">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id_categoria'] ?>"<?= selected($filtros['id_categoria'], $c['id_categoria']) ?>>
                    [<?= $c['tipo'] === 'INGRESO' ? '+' : '-' ?>] <?= e($c['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label">Desde</label>
        <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($filtros['desde']) ?>">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label">Hasta</label>
        <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($filtros['hasta']) ?>">
    </div>
    <div class="col-8 col-md-2">
        <label class="form-label">Buscar</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Concepto o doc." value="<?= e($filtros['q']) ?>">
    </div>
    <div class="col-4 col-md-1 d-grid">
        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i></button>
    </div>
    <div class="col-12 d-flex justify-content-between align-items-center pt-1 small">
        <div class="d-flex gap-3">
            <label><input type="radio" name="estado" value="1"<?= checked((string) $filtros['estado'] === '1') ?>> Activos</label>
            <label><input type="radio" name="estado" value="0"<?= checked((string) $filtros['estado'] === '0') ?>> Anulados</label>
            <label><input type="radio" name="estado" value=""<?= checked((string) $filtros['estado'] === '') ?>> Todos</label>
        </div>
        <a href="<?= e(url('transaccion/index')) ?>" class="text-decoration-none">Limpiar filtros</a>
    </div>
</form>

<!-- Resumen filtrado -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="kpi py-2 px-3"><div class="label">Ingresos</div><div class="fs-5 fw-bold text-success"><?= money($resumen['ingresos']) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="kpi py-2 px-3"><div class="label">Gastos</div><div class="fs-5 fw-bold text-danger"><?= money($resumen['gastos']) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="kpi py-2 px-3"><div class="label">Resultado</div><div class="fs-5 fw-bold <?= signo_class($resumen['resultado']) ?>"><?= money($resumen['resultado']) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="kpi py-2 px-3"><div class="label">% Gastos / Ingresos</div><div class="fs-5 fw-bold text-primary"><?= pct($resumen['porcentaje_gastos']) ?></div></div></div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Comprobante</th><th>Método</th><th class="num">Monto</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($items): foreach ($items as $t): $anulado = (int) $t['estado'] === 0; ?>
                <tr class="<?= $anulado ? 'opacity-50' : '' ?>">
                    <td class="small text-nowrap"><?= fecha($t['fecha']) ?></td>
                    <td><span class="badge <?= $t['tipo'] === 'INGRESO' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e($t['tipo']) ?></span></td>
                    <td><?= e($t['categoria']) ?></td>
                    <td>
                        <div class="fw-medium"><?= e($t['concepto']) ?></div>
                        <?php if ($anulado): ?><small class="text-danger">Anulado: <?= e($t['motivo_anulacion'] ?? '') ?></small><?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= e($t['tipo_comprobante']) ?> <?= e($t['numero_comprobante'] ?? '') ?></td>
                    <td class="small"><?= e($t['metodo_pago']) ?></td>
                    <td class="num fw-semibold <?= $t['tipo'] === 'INGRESO' ? 'text-success' : 'text-danger' ?>"><?= money($t['monto']) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if (!$anulado && $t['periodo_estado'] === 'ABIERTO'): ?>
                            <?php if (can('transacciones.editar')): ?>
                                <a href="<?= e(url('transaccion/editar', ['id' => $t['id_transaccion']])) ?>" class="btn btn-sm btn-soft" title="Editar"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                            <?php if (can('transacciones.anular')): ?>
                                <form method="post" action="<?= e(url('transaccion/anular')) ?>" class="d-inline" data-confirm="¿Seguro que desea anular este movimiento?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $t['id_transaccion'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Anular"><i class="bi bi-x-circle"></i></button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-soft-secondary"><?= $anulado ? 'Anulado' : 'Período cerrado' ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No se encontraron movimientos con los filtros seleccionados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <small class="text-muted"><?= e($pag->resumen()) ?></small>
        <?= $pag->links('transaccion/index', $filtros) ?>
    </div>
</div>
