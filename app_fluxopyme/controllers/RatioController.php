<?php
declare(strict_types=1);

final class RatioController extends Controller
{
    public function index(): void
    {
        $this->authorize('ratios.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $resultado = $periodo ? RatioService::calcular($empId, (int) $periodo['id_periodo']) : null;

        // Evolución histórica por año para gráfico
        $evolucion = [];
        foreach (array_reverse($periodos) as $p) {
            if ((int) $p['saldos'] > 0) {
                $r = RatioService::calcular($empId, (int) $p['id_periodo'])['ratios'];
                $evolucion[] = [
                    'anio' => (int) $p['anio'],
                    'rc'   => $r['razon_circulante']['valor'],
                    'roe'  => $r['roe']['valor'],
                    'roa'  => $r['roa']['valor'],
                    'mv'   => $r['margen_ventas']['valor'],
                    'ge'   => $r['grado_endeudamiento']['valor'],
                ];
            }
        }

        $this->view('ratios/index', [
            'titulo'    => 'Ratios financieros',
            'subtitulo' => '9 indicadores de Liquidez, Endeudamiento, Eficiencia y Rentabilidad',
            'periodos'  => $periodos,
            'periodo'   => $periodo,
            'resultado' => $resultado,
            'evolucion' => $evolucion,
        ]);
    }

    public function comparacion(): void
    {
        $this->authorize('ratios.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $sel = Periodo::seleccionado($empId, null, true);
        $anio = $this->queryInt('anio', (int) ($sel['anio'] ?? date('Y')));

        $comp = RatioService::comparacion($empId, $anio);

        $this->view('ratios/comparacion', [
            'titulo'   => 'Comparador sectorial',
            'subtitulo'=> 'Evaluación frente al promedio de la competencia del mismo sector (excluyendo la empresa evaluada)',
            'periodos' => $periodos,
            'anio'     => $anio,
            'comp'     => $comp,
        ]);
    }

    public function excel(): void
    {
        $this->authorize('ratios.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        if (!$periodo) {
            $this->redirect('ratio/index');
        }
        $res = RatioService::calcular($empId, (int) $periodo['id_periodo']);
        $filas = ExcelService::membrete($emp, 'RATIOS FINANCIEROS (9 INDICADORES)', 'Año ' . $periodo['anio']);
        $filas[] = ExcelService::filaEncabezado(['Categoría', 'Indicador', 'Fórmula', 'Valor', 'Unidad', 'Extra', 'Interpretación']);
        foreach ($res['ratios'] as $r) {
            $sVal = $r['unidad'] === '%' ? ExcelService::S_PCT : ExcelService::S_DEC;
            $filas[] = [
                ExcelService::celda($r['grupo'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($r['nombre'], ExcelService::S_SECTION, 's'),
                ExcelService::celda($r['formula'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($r['valor'], $sVal, $r['valor'] === null ? 's' : 'n'),
                ExcelService::celda($r['unidad'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($r['extra'] ?? '', ExcelService::S_TEXT, 's'),
                ExcelService::celda($r['interpretacion'], ExcelService::S_TEXT, 's'),
            ];
        }
        Auditoria::registrar('Ratios', 'EXPORTAR_EXCEL', '9 Ratios Financieros ' . $periodo['anio']);
        ExcelService::descargar('Ratios_Financieros_' . $periodo['anio'], [
            ['nombre' => 'Ratios Financieros', 'ancho' => [16, 32, 40, 12, 10, 12, 56], 'filas' => $filas],
        ]);
    }

    public function comparacionExcel(): void
    {
        $this->authorize('ratios.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $sel = Periodo::seleccionado($empId, null, true);
        $anio = $this->queryInt('anio', (int) ($sel['anio'] ?? date('Y')));
        $comp = RatioService::comparacion($empId, $anio);

        $filas = ExcelService::membrete($emp, 'COMPARADOR SECTORIAL', "Sector {$emp['sector']} · Año $anio (excluye empresa evaluada)");
        $filas[] = ExcelService::filaEncabezado(['Categoría', 'Indicador', $emp['nombre_comercial'] ?? 'Empresa', 'Promedio Sector', 'Diferencia', 'Unidad', 'Evaluación']);
        foreach ($comp['filas'] as $f) {
            $sNum = $f['unidad'] === '%' ? ExcelService::S_PCT : ExcelService::S_DEC;
            $filas[] = [
                ExcelService::celda($f['grupo'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($f['nombre'], ExcelService::S_SECTION, 's'),
                ExcelService::celda($f['empresa'], $sNum, $f['empresa'] === null ? 's' : 'n'),
                ExcelService::celda($f['sector'], $sNum, $f['sector'] === null ? 's' : 'n'),
                ExcelService::celda($f['diferencia'], $sNum, $f['diferencia'] === null ? 's' : 'n'),
                ExcelService::celda($f['unidad'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($f['evaluacion'], ExcelService::S_TEXT, 's'),
            ];
        }
        Auditoria::registrar('Ratios', 'EXPORTAR_EXCEL', "Comparador sectorial $anio");
        ExcelService::descargar('Comparador_Sectorial_' . $anio, [
            ['nombre' => 'Comparador Sectorial', 'ancho' => [16, 32, 20, 18, 14, 10, 24], 'filas' => $filas],
        ]);
    }
}
