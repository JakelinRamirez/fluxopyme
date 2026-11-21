<div class="fx-login-wrap">
    <button type="button" class="btn btn-sm fx-icon-btn fx-login-theme" data-toggle-theme title="Cambiar tema claro/oscuro">
        <i class="bi bi-sun-fill theme-icon-light"></i>
        <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
    </button>

    <div class="fx-login-inner">
        <div class="text-center mb-4">
            <div class="fx-login-logo">
                <img src="<?= asset('img/logo.svg') ?>" width="34" height="34" alt="">
            </div>
            <div class="fx-login-brand">FLUXO<span>PYME</span></div>
            <div class="fx-login-tag">ANF115 · GRUPO 02</div>
        </div>

        <div class="fx-login-card">
            <div class="text-center mb-4">
                <div class="fx-login-card-title">FLUXO<span>PYME</span></div>
                <span class="fx-hero-pill sm mt-1">ANF115 · GRUPO 02</span>
                <p class="text-muted small mt-2 mb-0">Sistema Integral de Gestión y Análisis Financiero</p>
            </div>

            <?php foreach (flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> py-2 small"><?= e($f['message']) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(url('auth/autenticar')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Correo Electrónico</label>
                    <div class="input-group fx-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control<?= err_class('email') ?>" id="email" name="email"
                               placeholder="usuario@empresa.sv" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
                    </div>
                    <?= err('email') ?>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Contraseña</label>
                    <div class="input-group fx-input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control<?= err_class('password') ?>" id="password" name="password"
                               placeholder="••••••••••" autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePass" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
                    </div>
                    <?= err('password') ?>
                </div>

                <button class="btn btn-primary w-100 py-2 fw-semibold fx-glow-btn" type="submit" style="letter-spacing:.04em">
                    <i class="bi bi-box-arrow-in-right me-2"></i>INICIAR SESIÓN
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top" style="border-color:var(--fx-border)!important">
                <a href="<?= e(url('home/index')) ?>" class="btn btn-sm btn-soft px-3">
                    <i class="bi bi-arrow-left me-1"></i>Volver a la Portada
                </a>
            </div>
        </div>

        <div class="text-center mt-4 small text-muted">
            Plataforma de Análisis Financiero © <?= date('Y') ?><br>
            <?= e(INSTITUCION) ?> · <?= e(MATERIA) ?>
        </div>
    </div>
</div>
<script>
document.getElementById('togglePass').addEventListener('click', function () {
    var p = document.getElementById('password');
    p.type = p.type === 'password' ? 'text' : 'password';
    this.innerHTML = p.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
});
</script>
