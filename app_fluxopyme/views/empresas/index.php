<?php /** @var array $empresas @var string $q */ $activaId = Auth::empresaId(); ?>
<div class="page-head">
    <div><h2>Empresas</h2><p>Administración multi-empresa: cada empresa mantiene catálogo, períodos y movimientos independientes.</p></div>
    <?php if (can('empresas.gestionar')): ?>
        <a href="<?= e(url('empresa/crear')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-building-add me-1"></i>Nueva empresa</a>
    <?php endif; ?>
</div>

<form class="filter-bar row g-2" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="r" value="empresa/index">
    <div class="col-md-10"><input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar por nombre comercial, razón social o NIT…" value="<?= e($q) ?>"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-search me-1"></i>Buscar</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Empresa</th><th>NIT / NRC</th><th>Sector</th><th>Contribuyente</th><th class="num">Períodos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($empresas as $emp): $esActiva = (int) $emp['id_empresa'] === $activaId; ?>
                <tr>
                    <td>
                        <div class="fw-semibold">
                            <?= e($emp['nombre_comercial']) ?>
                            <?php if ($esActiva): ?><span class="badge badge-soft-primary ms-1">Activa</span><?php endif; ?>
                        </div>
                        <small class="text-muted"><?= e($emp['razon_social']) ?></small>
                    </td>
                    <td class="small"><code><?= e($emp['nit']) ?></code><br><span class="text-muted">NRC: <?= e($emp['nrc'] ?? '—') ?></span></td>
                    <td><span class="badge badge-soft-info"><?= e($emp['sector']) ?></span></td>
                    <td class="small"><?= e($emp['tipo_contribuyente']) ?></td>
                    <td class="num"><?= (int) $emp['periodos'] ?></td>
                    <td><span class="badge <?= $emp['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $emp['estado'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if (!$esActiva && $emp['estado']): ?>
                            <form method="post" action="<?= e(url('empresa/cambiar')) ?>" class="d-inline">
                                <?= csrf_field() ?><input type="hidden" name="id_empresa" value="<?= (int) $emp['id_empresa'] ?>">
                                <button class="btn btn-sm btn-outline-primary" title="Seleccionar"><i class="bi bi-check2-square"></i></button>
                            </form>
                        <?php endif; ?>
                        <?php if (can('empresas.gestionar')): ?>
                            <a href="<?= e(url('empresa/usuarios', ['id' => $emp['id_empresa']])) ?>" class="btn btn-sm btn-soft" title="Usuarios"><i class="bi bi-people"></i></a>
                            <a href="<?= e(url('empresa/editar', ['id' => $emp['id_empresa']])) ?>" class="btn btn-sm btn-soft" title="Editar"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
