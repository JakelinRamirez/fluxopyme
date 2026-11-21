<?php
declare(strict_types=1);

final class AnalisisController extends Controller
{
    public function horizontal(): void
    {
        $this->authorize('analisis.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);

        // Elegir por defecto los 2 años más recientes con saldos (p. ej. 2024 vs 2025)
        $conSaldos = array_values(array_filter($periodos, fn($p) => (int) $p['saldos'] > 0));
        $idComp = $this->queryInt('comp', (int) ($conSaldos[0]['id_periodo'] ?? ($periodos[0]['id_periodo'] ?? 0)));
        $idBase = $this->queryInt('base', (int) ($conSaldos[1]['id_periodo'] ?? ($periodos[1]['id_periodo'] ?? 0)));

        $pBase = $idBase ? Periodo::find($idBase, $empId) : null;
        $pComp = $idComp ? Periodo::find($idComp, $empId) : null;
        $analisis = ($pBase && $pComp) ? AnalisisHorizontalService::comparar($empId, $idBase, $idComp) : null;

        $this->view('analisis/horizontal', [
            'titulo'   => 'Análisis horizontal',
            'subtitulo'=> 'Comparación interanual de variaciones absolutas (Δ US$) y porcentuales (%)',
            'periodos' => $periodos,
            'pBase'    => $pBase,
            'pComp'    => $pComp,
            'analisis' => $analisis,
        ]);
    }

    public function vertical(): void
    {
        $this->authorize('analisis.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        $analisis = $periodo ? AnalisisVerticalService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $this->view('analisis/vertical', [
            'titulo'   => 'Análisis vertical',
            'subtitulo'=> 'Estructura porcentual del Balance General y del Estado de Resultados',
            'periodos' => $periodos,
            'periodo'  => $periodo,
            'analisis' => $analisis,
        ]);
    }

    public function horizontalExcel(): void
    {
        $this->authorize('analisis.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $pBase = Periodo::find($this->queryInt('base'), $empId);
        $pComp = Periodo::find($this->queryInt('comp'), $empId);
        if (!$pBase || !$pComp) {
            flash('warning', 'Seleccione dos períodos válidos para exportar.');
            $this->redirect('analisis/horizontal');
        }
        $a = AnalisisHorizontalService::comparar($empId, (int) $pBase['id_periodo'], (int) $pComp['id_periodo']);

        $hBg = ExcelService::membrete($emp, 'ANÁLISIS HORIZONTAL — BALANCE GENERAL', "Comparativa {$pBase['anio']} vs {$pComp['anio']}");
        $hBg[] = ExcelService::filaEncabezado(['Código', 'Cuenta', (string) $pBase['anio'], (string) $pComp['anio'], 'Δ US$', '% Δ', 'Tendencia']);
        foreach ([1, 2, 3] as $g) {
            foreach ($a['balance'][$g] as $f) {
                $esSec = $f['nivel'] <= 2;
                $sTxt = $esSec ? ExcelService::S_SECTION : ExcelService::S_TEXT;
                $sMon = $esSec ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY;
                $hBg[] = [
                    ExcelService::celda($f['codigo'], $sTxt, 's'),
                    ExcelService::celda(str_repeat('  ', max(0, $f['nivel'] - 1)) . $f['nombre'], $sTxt, 's'),
                    ExcelService::celda((float) $f['base'], $sMon, 'n'),
                    ExcelService::celda((float) $f['actual'], $sMon, 'n'),
                    ExcelService::celda((float) $f['delta'], $sMon, 'n'),
                    ExcelService::celda($f['pct'], ExcelService::S_PCT, $f['pct'] === null ? 's' : 'n'),
                    ExcelService::celda($f['estado'], $sTxt, 's'),
                ];
            }
        }

        $hEr = ExcelService::membrete($emp, 'ANÁLISIS HORIZONTAL — ESTADO DE RESULTADOS', "Comparativa {$pBase['anio']} vs {$pComp['anio']}");
        $hEr[] = ExcelService::filaEncabezado(['Rubro', (string) $pBase['anio'], (string) $pComp['anio'], 'Δ US$', '% Δ', 'Tendencia']);
        foreach ($a['resultados_resumen'] as $r) {
            $sTxt = $r['destacado'] ? ExcelService::S_SECTION : ExcelService::S_TEXT;
            $sMon = $r['destacado'] ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY;
            $hEr[] = [
                ExcelService::celda($r['nombre'], $sTxt, 's'),
                ExcelService::celda((float) $r['base'], $sMon, 'n'),
                ExcelService::celda((float) $r['actual'], $sMon, 'n'),
                ExcelService::celda((float) $r['delta'], $sMon, 'n'),
                ExcelService::celda($r['pct'], ExcelService::S_PCT, $r['pct'] === null ? 's' : 'n'),
                ExcelService::celda($r['estado'], $sTxt, 's'),
            ];
        }

        Auditoria::registrar('Análisis', 'EXPORTAR_EXCEL', "Análisis Horizontal {$pBase['anio']} vs {$pComp['anio']}");
        ExcelService::descargar("Analisis_Horizontal_{$pBase['anio']}_{$pComp['anio']}", [
            ['nombre' => 'Balance General',      'ancho' => [12, 42, 16, 16, 16, 12, 14], 'filas' => $hBg],
            ['nombre' => 'Estado de Resultados', 'ancho' => [38, 16, 16, 16, 12, 14],     'filas' => $hEr],
        ]);
    }

    public function verticalExcel(): void
    {
        $this->authorize('analisis.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, true);
        if (!$periodo) {
            $this->redirect('analisis/vertical');
        }
        $a = AnalisisVerticalService::calcular($empId, (int) $periodo['id_periodo']);

        $hBg = ExcelService::membrete($emp, 'ANÁLISIS VERTICAL — BALANCE GENERAL', 'Año ' . $periodo['anio']);
        $hBg[] = ExcelService::filaEncabezado(['Código', 'Cuenta Contable', 'Monto (US$)', '% del Grupo']);
        foreach ([1, 2, 3] as $g) {
            foreach ($a['balance'][$g] as $f) {
                if (abs($f['monto']) < 0.01 && $f['nivel'] > 2) continue;
                $sTxt = $f['nivel'] === 1 ? ExcelService::S_TOTAL : ($f['nivel'] === 2 ? ExcelService::S_SECTION : ExcelService::S_TEXT);
                $sMon = $f['nivel'] === 1 ? ExcelService::S_MONEY_TOT : ($f['nivel'] === 2 ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY);
                $sPct = $f['nivel'] === 1 ? ExcelService::S_PCT_TOT : ExcelService::S_PCT;
                $hBg[] = [
                    ExcelService::celda($f['codigo'], $sTxt, 's'),
                    ExcelService::celda(str_repeat('  ', max(0, $f['nivel'] - 1)) . $f['nombre'], $sTxt, 's'),
                    ExcelService::celda((float) $f['monto'], $sMon, 'n'),
                    ExcelService::celda($f['peso'], $sPct, $f['peso'] === null ? 's' : 'n'),
                ];
            }
        }

        $hEr = ExcelService::membrete($emp, 'ANÁLISIS VERTICAL — ESTADO DE RESULTADOS', 'Año ' . $periodo['anio']);
        $hEr[] = ExcelService::filaEncabezado(['Rubro', 'Monto (US$)', '% sobre Ventas']);
        foreach ($a['er_resumen'] as $idx => $r) {
            $sTxt = $idx === 0 ? ExcelService::S_TOTAL : ($r['destacado'] ? ExcelService::S_SECTION : ExcelService::S_TEXT);
            $sMon = $idx === 0 ? ExcelService::S_MONEY_TOT : ($r['destacado'] ? ExcelService::S_MONEY_SEC : ExcelService::S_MONEY);
            $sPct = $idx === 0 ? ExcelService::S_PCT_TOT : ExcelService::S_PCT;
            $hEr[] = [
                ExcelService::celda($r['nombre'], $sTxt, 's'),
                ExcelService::celda((float) $r['monto'], $sMon, 'n'),
                ExcelService::celda($r['peso'], $sPct, $r['peso'] === null ? 's' : 'n'),
            ];
        }

        Auditoria::registrar('Análisis', 'EXPORTAR_EXCEL', 'Análisis Vertical ' . $periodo['anio']);
        ExcelService::descargar('Analisis_Vertical_' . $periodo['anio'], [
            ['nombre' => 'Balance General',      'ancho' => [14, 46, 18, 15], 'filas' => $hBg],
            ['nombre' => 'Estado de Resultados', 'ancho' => [42, 18, 16],     'filas' => $hEr],
        ]);
    }
}
