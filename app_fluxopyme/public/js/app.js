/* FluxoPyme — utilidades globales, tema claro/oscuro y configuración de Chart.js */
(function () {
    'use strict';

    // Paleta ejecutiva disponible ANTES de que cualquier vista cree gráficos Chart.js
    window.FX = {
        colors: ['#8B5CF6', '#22D3EE', '#10B981', '#F59E0B', '#F43F5E', '#A855F7', '#38BDF8', '#14B8A6', '#FB923C', '#6366F1'],
        violet: '#8B5CF6', cyan: '#22D3EE', green: '#10B981', red: '#F43F5E', amber: '#F59E0B',
        money: function (v) {
            var n = Number(v) || 0;
            return (n < 0 ? '-$' : '$') + Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        moneyShort: function (v) {
            var n = Number(v) || 0, a = Math.abs(n), s = n < 0 ? '-$' : '$';
            if (a >= 1e6) return s + (a / 1e6).toFixed(1) + 'M';
            if (a >= 1e3) return s + (a / 1e3).toFixed(1) + 'K';
            return s + a.toFixed(0);
        },
        theme: function () {
            return document.documentElement.getAttribute('data-theme') || 'dark';
        },
        applyChartTheme: function () {
            if (!window.Chart) return;
            var dark = window.FX.theme() === 'dark';
            var text = dark ? '#CBD5E1' : '#475569';
            var grid = dark ? 'rgba(167, 139, 250, 0.12)' : '#E8E5F3';
            var tipBg = dark ? '#1C1338' : '#1E1B4B';

            Chart.defaults.font.family = '"Inter", "Segoe UI", system-ui, sans-serif';
            Chart.defaults.font.size = 12;
            Chart.defaults.color = text;
            Chart.defaults.borderColor = grid;
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 8;
            Chart.defaults.plugins.legend.labels.color = text;
            Chart.defaults.plugins.tooltip.backgroundColor = tipBg;
            Chart.defaults.plugins.tooltip.titleColor = '#F8FAFC';
            Chart.defaults.plugins.tooltip.bodyColor = '#E2E8F0';
            Chart.defaults.plugins.tooltip.borderColor = 'rgba(167, 139, 250, 0.35)';
            Chart.defaults.plugins.tooltip.borderWidth = 1;
            Chart.defaults.plugins.tooltip.padding = 10;
            Chart.defaults.plugins.tooltip.cornerRadius = 8;
            Chart.defaults.maintainAspectRatio = false;

            if (Chart.instances) {
                Object.values(Chart.instances).forEach(function (ch) {
                    if (ch.options.scales) {
                        Object.values(ch.options.scales).forEach(function (sc) {
                            if (sc.ticks) sc.ticks.color = text;
                            if (sc.grid) sc.grid.color = grid;
                        });
                    }
                    if (ch.options.plugins && ch.options.plugins.legend && ch.options.plugins.legend.labels) {
                        ch.options.plugins.legend.labels.color = text;
                    }
                    ch.update('none');
                });
            }
        }
    };

    // Aplicar tema guardado inmediatamente (por defecto: dark ejecutivo) + sincronizar Bootstrap 5.3
    var saved = 'dark';
    try { saved = localStorage.getItem('fx_theme') || 'dark'; } catch (e) {}
    document.documentElement.setAttribute('data-theme', saved);
    document.documentElement.setAttribute('data-bs-theme', saved);
    window.FX.applyChartTheme();

    // Eventos globales al cargar el DOM
    document.addEventListener('DOMContentLoaded', function () {
        // Reloj en vivo en barra superior
        var clock = document.getElementById('fxClock');
        if (clock) {
            var tick = function () {
                var d = new Date();
                clock.textContent = d.toTimeString().slice(0, 8);
            };
            tick();
            setInterval(tick, 1000);
        }

        // Cerrar alertas automáticamente
        setTimeout(function () {
            document.querySelectorAll('.alert-dismissible[data-autoclose]').forEach(function (a) {
                if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(a).close();
            });
        }, 6000);

        // Tooltips
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            if (window.bootstrap) new bootstrap.Tooltip(el);
        });
    });

    // Alternar modo oscuro / claro y menú lateral móvil
    document.addEventListener('click', function (ev) {
        if (ev.target.closest('[data-toggle-theme]')) {
            var next = window.FX.theme() === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            document.documentElement.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('fx_theme', next); } catch (e) {}
            window.FX.applyChartTheme();
            return;
        }
        if (ev.target.closest('[data-toggle-sidebar]')) {
            document.body.classList.toggle('sidebar-open');
        }
        if (ev.target.classList && ev.target.classList.contains('fx-backdrop')) {
            document.body.classList.remove('sidebar-open');
        }
    });

    // Confirmación antes de acciones sensibles: <form data-confirm="¿Seguro?">
    document.addEventListener('submit', function (ev) {
        var f = ev.target;
        var msg = f.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
        var btn = f.querySelector('[type=submit]');
        if (btn && !f.hasAttribute('data-no-disable')) {
            setTimeout(function () { btn.disabled = true; }, 0);
        }
    });

    // Auto-envío de selects: <select data-autosubmit>
    document.addEventListener('change', function (ev) {
        if (ev.target.matches('[data-autosubmit]')) ev.target.form.submit();
    });

    // Formato de máscara simple: data-mask="0000-000000-000-0"
    document.addEventListener('input', function (ev) {
        var el = ev.target;
        var mask = el.getAttribute && el.getAttribute('data-mask');
        if (!mask) return;
        var digits = el.value.replace(/\D/g, '');
        var out = '', di = 0;
        for (var i = 0; i < mask.length && di < digits.length; i++) {
            out += mask[i] === '0' ? digits[di++] : mask[i];
        }
        el.value = out;
    });
})();
