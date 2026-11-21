<?php /** @var array $stats */ $totalReg = array_sum(array_column($stats, 'registros')); ?>
<div class="page-head">
    <div><h2>Respaldo de base de datos</h2><p>Descargue un archivo <code>.sql</code> completo generado en PHP puro, listo para restaurar en phpMyAdmin.</p></div>
    <form method="post" action="<?= e(url('sistema/descargarRespaldo')) ?>" data-no-disable>
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit"><i class="bi bi-database-down me-1"></i>Descargar respaldo SQL</button>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="kpi"><div class="label">Base de datos</div><div class="value fs-4"><?= e(DB_NAME) ?></div><div class="hint">Entorno: <?= e(APP_ENV) ?></div></div></div>
    <div class="col-md-4"><div class="kpi"><div class="label">Tablas</div><div class="value fs-4"><?= count($stats) ?></div><div class="hint">Motor InnoDB · utf8mb4</div></div></div>
    <div class="col-md-4"><div class="kpi primary"><div class="label">Registros totales</div><div class="value fs-4"><?= number_format($totalReg) ?></div><div class="hint">Incluye estructura y datos</div></div></div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Estado actual de las tablas</span></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr><th>Tabla</th><th class="num">Registros</th></tr></thead>
            <tbody>
            <?php foreach ($stats as $s): ?>
                <tr><td><code><?= e($s['tabla']) ?></code></td><td class="num fw-semibold"><?= number_format((int) $s['registros']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
