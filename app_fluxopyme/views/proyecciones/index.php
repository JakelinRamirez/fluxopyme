<?php /** @var array $proyecciones @var array $periodos */ ?>
<div class="page-head">
    <div><h2>Proyecciones financieras</h2><p>Simulación de ingresos, costos y utilidades en escenarios pesimista, base y optimista.</p></div>
</div>

<?php if (can('proyecciones.gestionar')): ?>
<form class="filter-bar row g-2 align-items-end" method="post" action="<?= e(url('proyeccion/crear')) ?>">
    <?= csrf_field() ?>
    <div class="col-md-3">
        <label class="form-label">Nombre de la proyección *</label>
        <input type="text" name="nombre" class="form-control form-control-sm<?= err_class('nombre') ?>" placeholder="Ej. Escenario expansión 2026-2028" value="<?= e(old('nombre')) ?>" required>
        <?= err('nombre') ?>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label">Año base</label>
        <select name="anio_base" class="form-select form-select-sm">
            <?php foreach ($periodos as $p): if ((int) $p['saldos'] === 0) continue; ?>
                <option value="<?= (int) $p['anio'] ?>"><?= (int) $p['anio'] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-1">
        <label class="form-label">Años</label>
        <select name="periodos" class="form-select form-select-sm">
            <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>"<?= selected($i, 3) ?>><?= $i ?></option><?php endfor; ?>
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label">Método</label>
        <select name="metodo" class="form-select form-select-sm">
            <option value="PORCENTAJE">% Crecimiento</option>
            <option value="TENDENCIA">Tendencia lineal</option>
        </select>
    </div>
    <div class="col-6 col-md-1">
        <label class="form-label">Tasa %</label>
        <input type="number" step="0.5" name="tasa_crecimiento" class="form-control form-control-sm" value="8">
    </div>
    <div class="col-6 col-md-1">
        <label class="form-label">± Esc. %</label>
        <input type="number" step="0.5" name="variacion_escenario" class="form-control form-control-sm" value="5">
    </div>
    <div class="col-6 col-md-2 d-grid">
        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-graph-up me-1"></i>Proyectar</button>
    </div>
</form>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nombre</th><th>Año base</th><th>Horizonte</th><th>Método</th><th>Parámetros</th><th>Creada por</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php if ($proyecciones): foreach ($proyecciones as $p): ?>
                <tr>
                    <td class="fw-medium"><?= e($p['nombre']) ?></td>
                    <td><?= (int) $p['anio_base'] ?></td>
                    <td><?= (int) $p['periodos'] ?> año(s)</td>
                    <td><span class="badge badge-soft-primary"><?= $p['metodo'] === 'TENDENCIA' ? 'Tendencia lineal' : '% Crecimiento' ?></span></td>
                    <td class="small text-muted"><?= $p['metodo'] === 'PORCENTAJE' ? num($p['tasa_crecimiento'], 1) . '% anual · ' : '' ?>±<?= num($p['variacion_escenario'], 1) ?>%</td>
                    <td class="small"><?= e($p['usuario']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('proyeccion/ver', ['id' => $p['id_proyeccion']])) ?>" class="btn btn-sm btn-primary"><i class="bi bi-eye me-1"></i>Ver escenarios</a>
                        <?php if (can('proyecciones.gestionar')): ?>
                            <form method="post" action="<?= e(url('proyeccion/eliminar')) ?>" class="d-inline" data-confirm="¿Eliminar esta proyección?">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id_proyeccion'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay proyecciones guardadas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
