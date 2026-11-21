<?php
declare(strict_types=1);

final class ResultadosController extends Controller
{
    public function index(): void
    {
        $this->authorize('estados.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $er = $periodo ? EstadoResultadosService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $this->view('estados/resultados', [
            'titulo'   => 'Estado de Resultados',
            'subtitulo'=> $periodo ? 'Del 1 de enero al 31 de diciembre de ' . $periodo['anio'] : 'Sin períodos registrados',
            'periodos' => $periodos,
            'periodo'  => $periodo,
            'er'       => $er,
        ]);
    }

    public function imprimir(): void
    {
        $this->authorize('estados.ver');
        $empId = $this->empresaId();
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $er = $periodo ? EstadoResultadosService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $this->view('estados/resultados', [
            'titulo'    => 'Estado de Resultados',
            'subtitulo' => $periodo ? 'Del 1 de enero al 31 de diciembre de ' . $periodo['anio'] : '',
            'periodos'  => [],
            'periodo'   => $periodo,
            'er'        => $er,
            'impresion' => true,
        ], 'print');
    }

    public function excel(): void
    {
        $this->authorize('estados.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        if (!$periodo) {
            flash('warning', 'No hay período disponible para exportar.');
            $this->redirect('resultados/index');
        }
        $er = EstadoResultadosService::calcular($empId, (int) $periodo['id_periodo']);
        $v = (float) $er['ventas_netas'];

        // Hoja 1: Estado de Resultados Integral
        $h1 = ExcelService::membrete($emp, 'ESTADO DE RESULTADOS INTEGRAL', 'Del 1 de enero al 31 de diciembre de ' . $periodo['anio']);
        $h1[] = ExcelService::filaEncabezado(['Concepto', 'Monto (US$)', '% sobre Ventas']);
        $lineas = [
            ['Ventas netas', $er['ventas_netas'], true],
            ['(-) Costo de ventas', -$er['costo_ventas'], false],
            ['(=) UTILIDAD BRUTA', $er['utilidad_bruta'], true],
            ['(-) Gastos de operación (Administración y Venta)', -$er['gastos_operacion'], false],
            ['(=) UTILIDAD OPERATIVA', $er['utilidad_operativa'], true],
            ['(+) Otros ingresos', $er['otros_ingresos'], false],
            ['(-) Gastos financieros y otros', -$er['gastos_otros'], false],
            ['(=) UTILIDAD ANTES DE IMPUESTOS', $er['utilidad_antes_impuestos'], true],
            ['(-) Reserva legal (7% Cód. Comercio art. 123)', -$er['reserva_legal'], false],
            ['(-) Impuesto sobre la Renta (' . num($er['tasa_isr'], 0) . '% LISR art. 41)', -$er['isr'], false],
            ['(=) UTILIDAD NETA DEL EJERCICIO', $er['utilidad_neta'], 'total'],
        ];
        foreach ($lineas as [$nom, $val, $tipo]) {
            $sTxt = $tipo === 'total' ? ExcelService::S_TOTAL : ($tipo ? ExcelService::S_SECTION : ExcelService::S_TEXT);
            $sMon = $tipo === 'total' ? ExcelService::S_MONEY_TOT : ($tipo ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY);
            $sPct = $tipo === 'total' ? ExcelService::S_PCT_TOT : ExcelService::S_PCT;
            $pctVal = abs($v) > 0 ? round(($val / $v) * 100, 2) : null;
            $h1[] = [
                ExcelService::celda($nom, $sTxt, 's'),
                ExcelService::celda((float) $val, $sMon, 'n'),
                ExcelService::celda($pctVal, $sPct, $pctVal === null ? 's' : 'n'),
            ];
        }

        // Hoja 2: Desglose por cuentas (Grupos 4 y 5)
        $h2 = ExcelService::membrete($emp, 'DESGLOSE DE CUENTAS DE RESULTADOS', 'Período ' . $periodo['anio']);
        $h2[] = ExcelService::filaEncabezado(['Código', 'Cuenta Contable', 'Saldo (US$)']);
        foreach ($er['filas'] as $f) {
            if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue;
            $esSec = $f['nivel'] <= 2;
            $h2[] = [
                ExcelService::celda($f['codigo'], $esSec ? ExcelService::S_SECTION : ExcelService::S_TEXT, 's'),
                ExcelService::celda(str_repeat('  ', max(0, $f['nivel'] - 1)) . $f['nombre'], $esSec ? ExcelService::S_SECTION : ExcelService::S_TEXT, 's'),
                ExcelService::celda((float) $f['monto'], $esSec ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY, 'n'),
            ];
        }

        Auditoria::registrar('Estados', 'EXPORTAR_EXCEL', 'Estado de Resultados ' . $periodo['anio']);
        ExcelService::descargar('Estado_Resultados_' . ($emp['nombre_comercial'] ?? 'Empresa') . '_' . $periodo['anio'], [
            ['nombre' => 'Estado de Resultados', 'ancho' => [50, 18, 16], 'filas' => $h1],
            ['nombre' => 'Desglose Cuentas',     'ancho' => [14, 48, 18], 'filas' => $h2],
        ]);
    }
}
