<?php
$iconosEquipo = ['bi-laptop', 'bi-database-lock', 'bi-pie-chart-fill', 'bi-journal-check', 'bi-shield-check'];
?>
<div class="fx-landing">
    <aside class="fx-landing-rail">
        <a class="fx-brand" href="<?= e(url('home/index')) ?>">
            <img src="<?= asset('img/logo.svg') ?>" alt="">
            <div>
                <div class="name">FLUXO<span>PYME</span></div>
                <small>ANF115 · Grupo 02</small>
            </div>
        </a>
        <div class="fx-nav">
            <div class="section">Acceso</div>
            <a href="<?= e(url('auth/login')) ?>" class="active">
                <i class="bi bi-box-arrow-in-right"></i><span>Ingresar</span>
            </a>
            <a href="#equipo">
                <i class="bi bi-people"></i><span>Equipo consultor</span>
            </a>
        </div>
        <div class="fx-sidebar-footer d-flex align-items-center justify-content-between">
            <span><?= e(INSTITUCION) ?></span>
            <button type="button" class="btn btn-sm fx-icon-btn" data-toggle-theme title="Cambiar tema">
                <i class="bi bi-sun-fill theme-icon-light"></i>
                <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
            </button>
        </div>
    </aside>

    <div class="fx-landing-main">
        <header class="fx-landing-bar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 d-lg-none">
                <img src="<?= asset('img/logo.svg') ?>" width="30" alt="">
                <strong style="letter-spacing:.04em">FLUXO<span style="color:var(--fx-300)">PYME</span></strong>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm fx-icon-btn" data-toggle-theme title="Cambiar tema claro/oscuro">
                    <i class="bi bi-sun-fill theme-icon-light"></i>
                    <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
                </button>
                <a href="<?= e(url('auth/login')) ?>" class="btn btn-sm btn-primary px-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Ingresar
                </a>
            </div>
        </header>

        <section class="fx-hero">
            <div class="fx-hero-pill mb-3">
                <i class="bi bi-cpu-fill me-2"></i>ANF115 · ANÁLISIS FINANCIERO · GRUPO 02
            </div>
            <h1 class="fx-hero-title">FLUXO<span>PYME</span></h1>
            <p class="fx-hero-sub">
                Plataforma Integral de Gestión Financiera, Estados Contables, Ratios y Análisis Sectorial para PYMES en El Salvador
            </p>
            <div class="fx-hero-chips">
                <span class="fx-chip"><i class="bi bi-bank"></i>Balances y Estados</span>
                <span class="fx-chip"><i class="bi bi-graph-up-arrow"></i>Análisis Horizontal, Vertical &amp; 9 Ratios</span>
                <span class="fx-chip"><i class="bi bi-file-earmark-bar-graph"></i>Reportes Ejecutivos</span>
            </div>
            <div class="mt-4">
                <a href="<?= e(url('auth/login')) ?>" class="btn btn-primary btn-lg px-4 fx-glow-btn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Entrar al Sistema
                </a>
            </div>
        </section>

        <section class="fx-team-section" id="equipo">
            <div class="text-center mb-4">
                <h2 class="fx-section-title">Equipo Consultor — Grupo 02</h2>
                <div class="fx-title-underline"></div>
                <p class="text-muted small mb-0">
                    <?= e(INSTITUCION) ?> · <?= e(MATERIA) ?> · Docente: <?= e(DOCENTE) ?>
                </p>
            </div>

            <div class="fx-team-grid">
                <?php foreach (INTEGRANTES as $idx => $int):
                    $partes = explode(' ', $int['nombre']);
                    $nombres = implode(' ', array_slice($partes, 0, 2));
                    $apellidos = implode(' ', array_slice($partes, 2));
                ?>
                    <div class="fx-member-card">
                        <div class="fx-member-icon"><i class="bi <?= e($iconosEquipo[$idx % count($iconosEquipo)]) ?>"></i></div>
                        <div class="fx-member-name"><?= e($nombres) ?></div>
                        <div class="fx-member-last"><?= e($apellidos) ?></div>
                        <span class="fx-carnet-pill"><?= e($int['carnet']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="fx-meta-strip">
            <div class="fx-meta-item">
                <i class="bi bi-people-fill"></i>
                <strong>Grupo 02</strong>
                <span><?= count(INTEGRANTES) ?> Integrantes</span>
            </div>
            <div class="fx-meta-item">
                <i class="bi bi-calculator-fill"></i>
                <strong>ANF115</strong>
                <span>Análisis Financiero</span>
            </div>
            <div class="fx-meta-item">
                <i class="bi bi-code-slash"></i>
                <strong>PHP 8 MVC</strong>
                <span>Arquitectura Propia</span>
            </div>
            <div class="fx-meta-item">
                <i class="bi bi-patch-check-fill"></i>
                <strong>Auditado</strong>
                <span>Control RBAC &amp; PDO</span>
            </div>
        </section>

        <footer class="fx-landing-footer">
            <span>Sistema Integral de Gestión y Análisis Financiero · <strong><?= e(MATERIA) ?></strong></span>
            <span><?= e(INSTITUCION) ?> · El Salvador (USD)</span>
        </footer>
    </div>
</div>
