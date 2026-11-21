<?php
/**
 * Layout de impresión / PDF (usar "Guardar como PDF" del navegador).
 * @var string $content
 */
$empresaActiva = Auth::empresa();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?= e($titulo) ?> · <?= e($empresaActiva['nombre_comercial'] ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/fluxopyme.css') ?>">
    <script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
    <style>
        body { background: #fff; }
        .sheet { max-width: 1000px; margin: 0 auto; padding: 2rem; }
        @page { size: letter; margin: 14mm; }
    </style>
</head>
<body>
<div class="sheet">
    <div class="no-print d-flex justify-content-end gap-2 mb-3">
        <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF</button>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.close(); history.back();">Cerrar</button>
    </div>
    <div class="print-head d-flex justify-content-between align-items-end">
        <div>
            <h1><?= e($empresaActiva['razon_social'] ?? APP_NAME) ?></h1>
            <div class="text-muted small">
                NIT: <?= e($empresaActiva['nit'] ?? '—') ?> · NRC: <?= e($empresaActiva['nrc'] ?? '—') ?>
                <?php if (!empty($empresaActiva['direccion'])): ?> · <?= e($empresaActiva['direccion']) ?><?php endif; ?>
            </div>
            <div class="fw-semibold mt-2" style="color:#4C1D95"><?= e($titulo) ?></div>
            <?php if (!empty($subtitulo)): ?><div class="small text-muted"><?= e($subtitulo) ?></div><?php endif; ?>
        </div>
        <div class="text-end small text-muted">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="34"><br>
            Generado: <?= date('d/m/Y H:i') ?><br>
            Por: <?= e(Auth::user()['nombre'] ?? '') ?><br>
            Cifras en dólares de los Estados Unidos (US$)
        </div>
    </div>
    <?= $content ?>
    <div class="mt-4 pt-2 border-top small text-muted d-flex justify-content-between">
        <span><?= APP_NAME ?> · <?= e(INSTITUCION) ?> · <?= e(MATERIA) ?></span>
        <span>Documento generado electrónicamente</span>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($scripts)) echo $scripts; ?>
</body>
</html>
