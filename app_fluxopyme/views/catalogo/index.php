<?php /** @var array $cuentas @var ?int $grupo */ ?>
<div class="page-head">
    <div><h2>Catálogo de cuentas jerárquico</h2><p>Estructura por código contable (1 Activos, 2 Pasivos, 3 Patrimonio, 4 Ingresos, 5 Costos/Gastos).</p></div>
    <?php if (can('catalogo.gestionar')): ?>
        <a href="<?= e(url('catalogo/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nueva cuenta</a>
    <?php endif; ?>
</div>

<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="<?= e(url('catalogo/index')) ?>" class="btn btn-sm <?= $grupo === null ? 'btn-primary' : 'btn-soft' ?>">Todos</a>
    <?php foreach (Cuenta::GRUPOS as $g => $info): ?>
        <a href="<?= e(url('catalogo/index', ['grupo' => $g])) ?>" class="btn btn-sm <?= $grupo === $g ? 'btn-primary' : 'btn-soft' ?>"><?= $g ?>. <?= e($info['nombre']) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle">
            <thead><tr><th>Cuenta</th><th>Naturaleza</th><th>Tipo</th><th>Rubro financiero</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($cuentas as $c): $n = min(5, max(1, (int) $c['nivel'])); ?>
                <tr class="<?= $n === 1 ? 'fin-row-1' : ($n === 2 ? 'fin-row-2' : '') ?>">
                    <td class="tree-indent-<?= $n ?>">
                        <span class="codigo me-2"><?= e($c['codigo']) ?></span>
                        <?= e($c['nombre']) ?>
                    </td>
                    <td><span class="badge <?= $c['naturaleza'] === 'DEUDORA' ? 'badge-soft-primary' : 'badge-soft-info' ?>"><?= e($c['naturaleza']) ?></span></td>
                    <td class="small"><?= $c['acepta_movimiento'] ? 'Movimiento' : '<strong>Agrupadora</strong>' ?></td>
                    <td class="small text-muted"><?= e(Cuenta::RUBROS[$c['rubro'] ?? ''] ?? ($c['rubro'] ?? '—')) ?></td>
                    <td><span class="badge <?= $c['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $c['estado'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if (can('catalogo.gestionar')): ?>
                            <a href="<?= e(url('catalogo/editar', ['id' => $c['id_cuenta']])) ?>" class="btn btn-sm btn-soft"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(url('catalogo/cambiarEstado')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id_cuenta'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" title="<?= $c['estado'] ? 'Desactivar' : 'Activar' ?>"><i class="bi <?= $c['estado'] ? 'bi-pause' : 'bi-play' ?>"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
