<?php
declare(strict_types=1);

final class BalanceController extends Controller
{
    public function index(): void
    {
        $this->authorize('estados.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $bg = $periodo ? BalanceGeneralService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $this->view('estados/balance', [
            'titulo'   => 'Balance General',
            'subtitulo'=> $periodo ? 'Estado de Situación Financiera al 31 de diciembre de ' . $periodo['anio'] : 'Sin períodos registrados',
            'periodos' => $periodos,
            'periodo'  => $periodo,
            'bg'       => $bg,
        ]);
    }

    public function imprimir(): void
    {
        $this->authorize('estados.ver');
        $empId = $this->empresaId();
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $bg = $periodo ? BalanceGeneralService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $this->view('estados/balance', [
            'titulo'     => 'Balance General (Estado de Situación Financiera)',
            'subtitulo'  => $periodo ? 'Al 31 de diciembre de ' . $periodo['anio'] : '',
            'periodos'   => [],
            'periodo'    => $periodo,
            'bg'         => $bg,
            'impresion'  => true,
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
            $this->redirect('balance/index');
        }
        $bg = BalanceGeneralService::calcular($empId, (int) $periodo['id_periodo']);
        $filas = ExcelService::membrete($emp, 'BALANCE GENERAL (ESTADO DE SITUACIÓN FINANCIERA)', 'Al 31 de diciembre de ' . $periodo['anio']);
        $filas[] = ExcelService::filaEncabezado(['Código', 'Cuenta Contable', 'Naturaleza', 'Saldo (US$)']);

        foreach ([1, 2, 3] as $g) {
            foreach ($bg['grupos'][$g] as $f) {
                if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue;
                $indent = str_repeat('  ', max(0, $f['nivel'] - 1));
                $esSec = $f['nivel'] <= 2;
                $sTxt = $esSec ? ExcelService::S_SECTION : ExcelService::S_TEXT;
                $sMon = $esSec ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY;
                $filas[] = [
                    ExcelService::celda($f['codigo'], $sTxt, 's'),
                    ExcelService::celda($indent . $f['nombre'], $sTxt, 's'),
                    ExcelService::celda($f['naturaleza'], $sTxt, 's'),
                    ExcelService::celda((float) $f['monto'], $sMon, 'n'),
                ];
            }
            $filas[] = [];
        }

        $filas[] = [
            ExcelService::celda('', ExcelService::S_TOTAL),
            ExcelService::celda('TOTAL ACTIVO', ExcelService::S_TOTAL),
            ExcelService::celda('', ExcelService::S_TOTAL),
            ExcelService::celda((float) $bg['total_activo'], ExcelService::S_MONEY_TOT, 'n'),
        ];
        $filas[] = [
            ExcelService::celda('', ExcelService::S_TOTAL),
            ExcelService::celda('TOTAL PASIVO + PATRIMONIO', ExcelService::S_TOTAL),
            ExcelService::celda($bg['cuadra'] ? 'CUADRADO' : 'DESCUADRE', ExcelService::S_TOTAL),
            ExcelService::celda((float) $bg['pasivo_mas_patrimonio'], ExcelService::S_MONEY_TOT, 'n'),
        ];
        if (!$bg['cuadra']) {
            $filas[] = [
                ExcelService::celda('', ExcelService::S_SECTION),
                ExcelService::celda('DIFERENCIA ECUACIÓN PATRIMONIAL', ExcelService::S_SECTION),
                ExcelService::celda('', ExcelService::S_SECTION),
                ExcelService::celda((float) $bg['diferencia'], ExcelService::S_MONEY_SEC, 'n'),
            ];
        }

        Auditoria::registrar('Estados', 'EXPORTAR_EXCEL', 'Balance General ' . $periodo['anio']);
        ExcelService::descargar('Balance_General_' . ($emp['nombre_comercial'] ?? 'Empresa') . '_' . $periodo['anio'], [
            ['nombre' => 'Balance General', 'ancho' => [14, 48, 15, 18], 'filas' => $filas],
        ]);
    }
}
