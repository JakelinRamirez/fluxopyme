<div class="page-head">
    <div><h2>Acerca de <?= APP_NAME ?></h2><p>Sistema Web de Gestión y Análisis Financiero para PYMES en El Salvador.</p></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><span class="card-title"><i class="bi bi-mortarboard me-2 text-primary"></i>Información académica</span></div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?= asset('img/logo.svg') ?>" width="54" alt="">
                    <div>
                        <h4 class="mb-0 fw-bold" style="color:var(--fx-text-strong)">Fluxo<span class="text-primary">Pyme</span> <small class="text-muted fs-6">v<?= APP_VERSION ?></small></h4>
                        <div class="small text-muted">Arquitectura MVC · PHP <?= PHP_VERSION ?> · MySQL/MariaDB (PDO)</div>
                    </div>
                </div>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Institución</dt><dd class="col-sm-8 fw-medium"><?= e(INSTITUCION) ?></dd>
                    <dt class="col-sm-4 text-muted">Asignatura</dt><dd class="col-sm-8 fw-medium"><?= e(MATERIA) ?></dd>
                    <dt class="col-sm-4 text-muted">Docente</dt><dd class="col-sm-8 fw-medium"><?= e(DOCENTE) ?></dd>
                    <dt class="col-sm-4 text-muted">Equipo</dt><dd class="col-sm-8 fw-medium"><?= e(GRUPO) ?></dd>
                    <dt class="col-sm-4 text-muted">Moneda / País</dt><dd class="col-sm-8">Dólar estadounidense (US$) · El Salvador</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><span class="card-title"><i class="bi bi-people me-2 text-primary"></i>Integrantes del <?= e(GRUPO) ?></span></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Nombre</th><th>Carnet</th></tr></thead>
                    <tbody>
                    <?php foreach (INTEGRANTES as $int): ?>
                        <tr><td class="fw-medium"><?= e($int['nombre']) ?></td><td><code><?= e($int['carnet']) ?></code></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
