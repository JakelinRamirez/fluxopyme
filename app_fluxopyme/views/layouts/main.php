<?php
/** @var string $content */
$usuario = Auth::user();
$empresaActiva = Auth::empresa();
$empresasUsuario = Auth::empresas();
$puedeCambiar = Auth::puedeCambiarEmpresa();
$iniciales = '';
foreach (array_slice(preg_split('/\s+/', trim($usuario['nombre'] ?? 'U')), 0, 2) as $p) {
    $iniciales .= mb_strtoupper(mb_substr($p, 0, 1));
}
?>
<!doctype html>
<html lang="es" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/fluxopyme.css') ?>">
    <script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
</head>
<body>
<aside class="fx-sidebar" id="sidebar">
    <a class="fx-brand" href="<?= e(url('dashboard/index')) ?>">
        <img src="<?= asset('img/logo.svg') ?>" alt="">
        <div>
            <div class="name">FLUXO<span>PYME</span></div>
            <small>ANF115 · Grupo 02</small>
        </div>
    </a>
    <nav class="fx-nav">
        <?php foreach (Menu::items() as $seccion => $items):
            $visibles = array_filter($items, fn($i) => can($i[3]));
            if (!$visibles) continue; ?>
            <div class="section"><?= e($seccion) ?></div>
            <?php foreach ($visibles as [$label, $route, $icon, $perm, $prefix]): ?>
                <a class="<?= active($prefix) ?>" href="<?= e(url($route)) ?>">
                    <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="fx-sidebar-footer">
        <?= e(MATERIA) ?><br><?= e(INSTITUCION) ?> · <?= e(GRUPO) ?>
    </div>
</aside>
<div class="fx-backdrop"></div>

<div class="fx-main">
    <header class="fx-topbar">
        <button class="btn btn-sm fx-icon-btn d-lg-none" type="button" data-toggle-sidebar aria-label="Menú">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="me-auto">
            <h1><?= e($titulo) ?></h1>
            <?php if (!empty($subtitulo)): ?><div class="subtitle d-none d-md-block"><?= e($subtitulo) ?></div><?php endif; ?>
        </div>

        <span class="fx-clock-pill d-none d-xl-inline-flex" title="Hora del sistema">
            <i class="bi bi-clock"></i><span id="fxClock">--:--:--</span>
        </span>

        <?php if ($empresaActiva): ?>
            <?php if ($puedeCambiar): ?>
                <form method="post" action="<?= e(url('empresa/cambiar')) ?>" class="fx-company-select d-none d-sm-flex" title="Cambiar empresa activa">
                    <?= csrf_field() ?>
                    <i class="bi bi-building"></i>
                    <select name="id_empresa" class="form-select form-select-sm" data-autosubmit aria-label="Empresa activa">
                        <?php foreach ($empresasUsuario as $emp): ?>
                            <option value="<?= (int) $emp['id_empresa'] ?>"<?= selected($emp['id_empresa'], $empresaActiva['id_empresa'] ?? '') ?>>
                                <?= e($emp['nombre_comercial']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php else: ?>
                <div class="fx-company-badge d-none d-sm-inline-flex" title="Empresa asignada">
                    <i class="bi bi-building"></i>
                    <span><?= e($empresaActiva['nombre_comercial']) ?></span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <button type="button" class="btn btn-sm fx-icon-btn" data-toggle-theme title="Cambiar modo oscuro / claro" aria-label="Cambiar tema">
            <i class="bi bi-sun-fill theme-icon-light"></i>
            <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
        </button>

        <div class="dropdown">
            <button class="btn p-0 border-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="fx-avatar"><?= e($iniciales) ?></span>
                <span class="d-none d-md-block text-start lh-sm">
                    <span class="fw-semibold d-block" style="font-size:.83rem;color:var(--fx-text-strong)"><?= e($usuario['nombre'] ?? '') ?></span>
                    <span class="text-muted" style="font-size:.72rem"><?= e($usuario['rol'] ?? '') ?></span>
                </span>
                <i class="bi bi-chevron-down text-muted small"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><h6 class="dropdown-header"><?= e($usuario['email'] ?? '') ?></h6></li>
                <li><a class="dropdown-item" href="<?= e(url('perfil/index')) ?>"><i class="bi bi-person-circle me-2"></i>Mi perfil</a></li>
                <li><a class="dropdown-item" href="<?= e(url('sistema/acerca')) ?>"><i class="bi bi-info-circle me-2"></i>Acerca de</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="<?= e(url('auth/salir')) ?>">
                        <?= csrf_field() ?>
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="fx-content">
        <?php foreach (flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show d-flex align-items-center gap-2" role="alert" data-autoclose>
                <i class="bi <?= ['success' => 'bi-check-circle-fill', 'danger' => 'bi-exclamation-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill'][$f['type']] ?? 'bi-info-circle-fill' ?>"></i>
                <div><?= e($f['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <footer class="fx-footer">
        <span>© <?= date('Y') ?> <?= APP_NAME ?> v<?= APP_VERSION ?> · <?= e($empresaActiva['razon_social'] ?? '') ?></span>
        <span><?= e(INSTITUCION) ?> · <?= e(MATERIA) ?> · <?= e(GRUPO) ?></span>
    </footer>
</div>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<?php if (!empty($scripts)) echo $scripts; ?>
</body>
</html>
