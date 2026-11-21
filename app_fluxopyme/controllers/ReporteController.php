<?php
declare(strict_types=1);

final class ReporteController extends Controller
{
    public function index(): void
    {
        $this->authorize('reportes.ver');
        $empId = $this->empresaId();
        $data = $this->armarDatos($empId);
        $this->view('reportes/index', $data + [
            'titulo'    => 'Reportes financieros',
            'subtitulo' => 'Informes por período, gráficos y exportación a PDF / CSV',
        ]);
    }

    public function imprimir(): void
    {
        $this->authorize('reportes.exportar');
        $empId = $this->empresaId();
        $data = $this->armarDatos($empId);
        $this->view('reportes/imprimir', $data + [
            'titulo'    => 'Informe Financiero por Período',
            'subtitulo' => 'Del ' . fecha($data['desde']) . ' al ' . fecha($data['hasta']),
        ], 'print');
    }

    public function csv(): void
    {
        $this->authorize('reportes.exportar');
        $empId = $this->empresaId();
        $data = $this->armarDatos($empId);
        $emp = Auth::empresa();

        $filename = 'reporte_' . preg_replace('/[^a-z0-9]+/i', '_', $emp['nombre_comercial'] ?? 'empresa') . "_{$data['desde']}_{$data['hasta']}.csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para Excel
        fputcsv($out, ['Fecha', 'Tipo', 'Categoría', 'Comprobante', 'N° Comprobante', 'Método de pago', 'Concepto', 'Monto (US$)', 'Registrado por']);
        foreach ($data['movimientos'] as $m) {
            fputcsv($out, [
                $m['fecha'], $m['tipo'], $m['categoria'], $m['tipo_comprobante'],
                $m['numero_comprobante'] ?? '', $m['metodo_pago'], $m['concepto'],
                number_format((float) $m['monto'], 2, '.', ''), $m['usuario'],
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Ingresos totales', number_format($data['resumen']['ingresos'], 2, '.', '')]);
        fputcsv($out, ['Gastos totales', number_format($data['resumen']['gastos'], 2, '.', '')]);
        fputcsv($out, ['Resultado financiero', number_format($data['resumen']['resultado'], 2, '.', '')]);
        fputcsv($out, ['% Gastos sobre ingresos', $data['resumen']['porcentaje_gastos'] !== null ? $data['resumen']['porcentaje_gastos'] . '%' : 'N/D']);
        fclose($out);
        Auditoria::registrar('Reportes', 'EXPORTAR_CSV', "Exportación CSV del {$data['desde']} al {$data['hasta']}");
        exit;
    }

    public function excel(): void
    {
        $this->authorize('reportes.exportar');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $data = $this->armarDatos($empId);
        $r = $data['resumen'];

        $h1 = ExcelService::membrete($emp, 'INFORME FINANCIERO POR PERÍODO', 'Del ' . fecha($data['desde']) . ' al ' . fecha($data['hasta']));
        $h1[] = ExcelService::filaEncabezado(['Indicador', 'Valor']);
        $h1[] = [ExcelService::celda('Ingresos totales', ExcelService::S_SECTION), ExcelService::celda((float) $r['ingresos'], ExcelService::S_MONEY_SEC, 'n')];
        $h1[] = [ExcelService::celda('Gastos totales', ExcelService::S_SECTION), ExcelService::celda((float) $r['gastos'], ExcelService::S_MONEY_SEC, 'n')];
        $h1[] = [ExcelService::celda('Resultado financiero', ExcelService::S_TOTAL), ExcelService::celda((float) $r['resultado'], ExcelService::S_MONEY_TOT, 'n')];
        $h1[] = [ExcelService::celda('% Gastos sobre ingresos', ExcelService::S_TOTAL), ExcelService::celda($r['porcentaje_gastos'], ExcelService::S_PCT_TOT, $r['porcentaje_gastos'] === null ? 's' : 'n')];
        $h1[] = [];
        $h1[] = ExcelService::filaEncabezado(['Categoría', 'Tipo', 'Movimientos', 'Total (US$)']);
        foreach ($data['porCategoria'] as $c) {
            $h1[] = [
                ExcelService::celda($c['nombre'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($c['tipo'], ExcelService::S_TEXT, 's'),
                ExcelService::celda((int) $c['movimientos'], ExcelService::S_INT, 'n'),
                ExcelService::celda((float) $c['total'], ExcelService::S_MONEY, 'n'),
            ];
        }

        $h2 = ExcelService::membrete($emp, 'DETALLE DE MOVIMIENTOS', 'Del ' . fecha($data['desde']) . ' al ' . fecha($data['hasta']));
        $h2[] = ExcelService::filaEncabezado(['Fecha', 'Tipo', 'Categoría', 'Comprobante', 'N° Comprobante', 'Método', 'Concepto', 'Monto (US$)', 'Usuario']);
        foreach ($data['movimientos'] as $m) {
            $h2[] = [
                ExcelService::celda(fecha($m['fecha']), ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['tipo'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['categoria'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['tipo_comprobante'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['numero_comprobante'] ?? '', ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['metodo_pago'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($m['concepto'], ExcelService::S_TEXT, 's'),
                ExcelService::celda((float) $m['monto'], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($m['usuario'], ExcelService::S_TEXT, 's'),
            ];
        }

        Auditoria::registrar('Reportes', 'EXPORTAR_EXCEL', "Informe Excel del {$data['desde']} al {$data['hasta']}");
        ExcelService::descargar("Reporte_Financiero_{$data['desde']}_{$data['hasta']}", [
            ['nombre' => 'Resumen',     'ancho' => [34, 16, 14, 18], 'filas' => $h1],
            ['nombre' => 'Movimientos', 'ancho' => [12, 10, 26, 14, 18, 15, 42, 16, 22], 'filas' => $h2],
        ]);
    }

    private function armarDatos(int $empId): array
    {
        $desde = (string) $this->query('desde', date('Y') . '-01-01');
        $hasta = (string) $this->query('hasta', date('Y') . '-12-31');
        $tipo  = (string) $this->query('tipo', '');
        $f = ['desde' => $desde, 'hasta' => $hasta, 'tipo' => $tipo, 'solo_activos' => true];

        return [
            'desde'        => $desde,
            'hasta'        => $hasta,
            'tipo'         => $tipo,
            'resumen'      => Transaccion::resumenFinanciero($empId, $f),
            'porCategoria' => Transaccion::resumenPorCategoria($empId, $f),
            'movimientos'  => Transaccion::todasParaExportar($empId, $f),
        ];
    }
}
