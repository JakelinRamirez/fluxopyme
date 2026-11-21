<?php /** @var array $periodos */ ?>
<div class="page-head">
    <div><h2>Períodos fiscales</h2><p>Ejercicios del 1 de enero al 31 de diciembre. Un período cerrado impide alterar transacciones y saldos.</p></div>
</div>

<?php if (can('periodos.gestionar')): ?>
<form class="filter-bar row g-2 align-items-end" method="post" action="<?= e(url('periodo/crear')) ?>">
    <?= csrf_field() ?>
    <div class="col-md-4"><label class="form-label">Nuevo año fiscal</label><input type="number" name="anio" min="2000" max="2100" class="form-control form-control-sm" value="<?= (int) date('Y') + 1 ?>" required></div>
    <div class="col-md-3 d-grid"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-calendar-plus me-1"></i>Abrir período</button></div>
</form>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Año</th><th>Vigencia</th><th>Estado</th><th class="num">Transacciones</th><th class="num">Saldos</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($periodos as $p): $abierto = $p['estado'] === 'ABIERTO'; ?>
                <tr>
                    <td class="fw-bold fs-5"><?= (int) $p['anio'] ?></td>
                    <td class="small text-muted"><?= fecha($p['fecha_inicio']) ?> — <?= fecha($p['fecha_fin']) ?></td>
                    <td><span class="badge <?= $abierto ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= e($p['estado']) ?></span></td>
                    <td class="num"><?= (int) $p['transacciones'] ?></td>
                    <td class="num"><?= (int) $p['saldos'] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('balance/index', ['periodo' => $p['id_periodo']])) ?>" class="btn btn-sm btn-soft">Balance</a>
                        <a href="<?= e(url('resultados/index', ['periodo' => $p['id_periodo']])) ?>" class="btn btn-sm btn-soft">Resultados</a>
                        <?php if (can('periodos.gestionar')): ?>
                            <?php if ($abierto): ?>
                                <form method="post" action="<?= e(url('periodo/cerrar')) ?>" class="d-inline" data-confirm="¿Cerrar el período fiscal <?= (int) $p['anio'] ?>?">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id_periodo'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-lock me-1"></i>Cerrar</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('periodo/reabrir')) ?>" class="d-inline" data-confirm="¿Reabrir el período fiscal <?= (int) $p['anio'] ?>?">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id_periodo'] ?>">
                                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-unlock me-1"></i>Reabrir</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
