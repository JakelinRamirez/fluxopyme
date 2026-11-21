<?php
/** @var int $code @var string $titulo @var string $mensaje @var ?string $detalle */
$enApp = Auth::check() && $code !== 500;
?>
<div class="<?= $enApp ? 'py-5' : 'min-vh-100 d-flex align-items-center' ?>">
    <div class="container" style="max-width:560px">
        <div class="card text-center">
            <div class="card-body p-5">
                <div class="display-4 fw-bold mb-2" style="color:#7C3AED"><?= (int) $code ?></div>
                <h2 class="h4 fw-bold"><?= e($titulo) ?></h2>
                <p class="text-muted"><?= e($mensaje) ?></p>
                <?php if (!empty($detalle)): ?>
                    <div class="alert alert-light border small text-start"><?= e($detalle) ?></div>
                <?php endif; ?>
                <a href="<?= e(url(Auth::check() ? 'dashboard/index' : 'auth/login')) ?>" class="btn btn-primary mt-2">
                    <i class="bi bi-house me-1"></i><?= Auth::check() ? 'Volver al panel' : 'Ir al inicio de sesión' ?>
                </a>
            </div>
        </div>
    </div>
</div>
