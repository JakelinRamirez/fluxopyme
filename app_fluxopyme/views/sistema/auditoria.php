<?php /** @var array $eventos @var array $modulos @var array $filtros @var Paginator $pag */ ?>
<div class="page-head">
    <div><h2>Bitácora de auditoría</h2><p>Registro trazable de acciones sensibles, inicios de sesión y cambios.</p></div>
</div>

<form class="filter-bar row g-2 align-items-end" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="sistema/auditoria">
    <div class="col-md-3">
        <label class="form-label">Módulo</label>
        <select name="modulo" class="form-select form-select-sm">
            <option value="">Todos</option>
            <?php foreach ($modulos as $m): ?><option value="<?= e($m) ?>"<?= selected($filtros['modulo'], $m) ?>><?= e($m) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control form-control-sm" value="<?= e($filtros['desde']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($filtros['hasta']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Buscar</label><input type="text" name="q" class="form-control form-control-sm" placeholder="Acción o detalle…" value="<?= e($filtros['q']) ?>"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm" type="submit">Filtrar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Empresa</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
            <tbody>
            <?php if ($eventos): foreach ($eventos as $ev): ?>
                <tr>
                    <td class="small text-nowrap"><?= fecha($ev['fecha'], true) ?></td>
                    <td class="small fw-medium"><?= e($ev['usuario'] ?? 'Sistema') ?></td>
                    <td class="small text-muted"><?= e($ev['empresa'] ?? '—') ?></td>
                    <td><span class="badge badge-soft-primary"><?= e($ev['modulo']) ?></span></td>
                    <td><code class="small"><?= e($ev['accion']) ?></code></td>
                    <td class="small"><?= e($ev['detalle'] ?? '') ?></td>
                    <td class="small text-muted"><?= e($ev['ip'] ?? '') ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No hay eventos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e($pag->resumen()) ?></small>
        <?= $pag->links('sistema/auditoria', $filtros) ?>
    </div>
</div>
