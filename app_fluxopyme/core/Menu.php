<?php
declare(strict_types=1);

/**
 * Definición del menú lateral. Cada opción se muestra solo si el usuario
 * tiene el permiso (o cualquiera de los permisos si es un arreglo).
 */
final class Menu
{
    public static function items(): array
    {
        return [
            'General' => [
                ['Dashboard', 'dashboard/index', 'bi-grid-1x2-fill', 'dashboard.ver', 'dashboard'],
            ],
            'Operaciones' => [
                ['Ingresos y gastos', 'transaccion/index', 'bi-arrow-left-right', 'transacciones.ver', 'transaccion'],
                ['Categorías', 'categoria/index', 'bi-tags', 'categorias.ver', 'categoria'],
                ['Reportes', 'reporte/index', 'bi-file-earmark-bar-graph', 'reportes.ver', 'reporte'],
            ],
            'Gestión contable' => [
                ['Empresas', 'empresa/index', 'bi-buildings', 'empresas.gestionar', 'empresa'],
                ['Catálogo de cuentas', 'catalogo/index', 'bi-diagram-3', 'catalogo.ver', 'catalogo'],
                ['Períodos fiscales', 'periodo/index', 'bi-calendar3', 'periodos.ver', 'periodo'],
                ['Saldos por período', 'saldo/index', 'bi-journal-text', 'saldos.ver', 'saldo'],
            ],
            'Estados financieros' => [
                ['Balance General', 'balance/index', 'bi-bank', 'estados.ver', 'balance'],
                ['Estado de Resultados', 'resultados/index', 'bi-graph-up-arrow', 'estados.ver', 'resultados'],
            ],
            'Análisis estratégico' => [
                ['Ratios financieros', 'ratio/index', 'bi-pie-chart', 'ratios.ver', 'ratio/index'],
                ['Comparador sectorial', 'ratio/comparacion', 'bi-trophy', 'ratios.ver', 'ratio/comparacion'],
                ['Análisis horizontal', 'analisis/horizontal', 'bi-arrows-expand-vertical', 'analisis.ver', 'analisis/horizontal'],
                ['Análisis vertical', 'analisis/vertical', 'bi-bar-chart-steps', 'analisis.ver', 'analisis/vertical'],
            ],
            'Planificación y RR. HH.' => [
                ['Presupuestos', 'presupuesto/index', 'bi-wallet2', 'presupuestos.ver', 'presupuesto'],
                ['Proyecciones', 'proyeccion/index', 'bi-graph-up', 'proyecciones.ver', 'proyeccion'],
                ['Empleados', 'empleado/index', 'bi-person-badge', 'empleados.ver', 'empleado'],
                ['Planillas', 'planilla/index', 'bi-cash-stack', 'planillas.ver', 'planilla'],
            ],
            'Seguridad y sistema' => [
                ['Gestión de usuarios', 'usuario/index', 'bi-people-fill', ['usuarios.gestionar', 'usuarios.empresa'], 'usuario'],
                ['Roles y permisos', 'rol/index', 'bi-shield-lock', 'roles.gestionar', 'rol'],
                ['Parámetros legales', 'sistema/parametros', 'bi-sliders', 'parametros.gestionar', 'sistema/parametros'],
                ['Auditoría', 'sistema/auditoria', 'bi-clipboard-data', 'sistema.auditoria', 'sistema/auditoria'],
                ['Respaldo SQL', 'sistema/respaldo', 'bi-database-down', 'sistema.respaldo', 'sistema/respaldo'],
            ],
        ];
    }
}
