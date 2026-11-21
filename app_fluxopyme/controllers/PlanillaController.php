<?php
declare(strict_types=1);

final class PlanillaController extends Controller
{
    public function index(): void
    {
        $this->authorize('planillas.ver');
        $empId = $this->empresaId();
        $this->view('planillas/index', [
            'titulo'    => 'Planillas de sueldo',
            'subtitulo' => 'ISSS, AFP, Renta (D.L. N.° 10), INSAFORP, Aguinaldo (diciembre) y Quincena 25 (enero)',
            'planillas' => Planilla::listar($empId),
        ]);
    }

    public function generar(): void
    {
        $this->authorize('planillas.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $anio = $this->inputInt('anio', (int) date('Y'));
        $mes  = $this->inputInt('mes', (int) date('n'));

        if ($anio < 2000 || $anio > 2100 || $mes < 1 || $mes > 12) {
            flash('danger', 'Año o mes inválido.');
            $this->redirect('planilla/index');
        }
        if (Planilla::existe($empId, $anio, $mes)) {
            flash('warning', 'Ya existe una planilla generada para ' . mes_nombre($mes) . " $anio.");
            $this->redirect('planilla/index');
        }

        $lineas = PlanillaService::calcularParaEmpresa($empId, $anio, $mes);
        if (!$lineas) {
            flash('warning', 'No hay empleados activos registrados en la empresa para generar la planilla.');
            $this->redirect('planilla/index');
        }

        $id = Planilla::crearConDetalle($empId, $anio, $mes, Auth::id(), $lineas);
        $extra = $mes === 12 ? ' (incluye Aguinaldo)' : ($mes === 1 ? ' (incluye Quincena 25)' : '');
        Auditoria::registrar('Planillas', 'GENERAR', "Planilla #$id de " . mes_nombre($mes) . " $anio$extra (" . count($lineas) . ' empleados)');
        flash('success', 'Planilla de ' . mes_nombre($mes) . " $anio generada en borrador$extra.");
        $this->redirect('planilla/ver', ['id' => $id]);
    }

    public function ver(): void
    {
        $this->authorize('planillas.ver');
        $empId = $this->empresaId();
        $planilla = $this->orFail(Planilla::find($this->queryInt('id'), $empId));
        $detalle = Planilla::detalle((int) $planilla['id_planilla']);

        $this->view('planillas/ver', [
            'titulo'   => 'Planilla · ' . mes_nombre((int) $planilla['mes']) . ' ' . $planilla['anio'],
            'subtitulo'=> 'Estado: ' . $planilla['estado'] . ' · Generada por ' . $planilla['usuario'],
            'planilla' => $planilla,
            'detalle'  => $detalle,
        ]);
    }

    public function imprimir(): void
    {
        $this->authorize('planillas.ver');
        $empId = $this->empresaId();
        $planilla = $this->orFail(Planilla::find($this->queryInt('id'), $empId));
        $detalle = Planilla::detalle((int) $planilla['id_planilla']);

        $this->view('planillas/ver', [
            'titulo'    => 'Planilla de Sueldos · ' . mes_nombre((int) $planilla['mes']) . ' ' . $planilla['anio'],
            'subtitulo' => 'Estado: ' . $planilla['estado'],
            'planilla'  => $planilla,
            'detalle'   => $detalle,
            'impresion' => true,
        ], 'print');
    }

    public function excel(): void
    {
        $this->authorize('planillas.ver');
        $empId = $this->empresaId();
        $emp = Auth::empresa();
        $planilla = $this->orFail(Planilla::find($this->queryInt('id'), $empId));
        $detalle = Planilla::detalle((int) $planilla['id_planilla']);

        $mesNom = mes_nombre((int) $planilla['mes']);
        $filas = ExcelService::membrete($emp, "PLANILLA DE SUELDOS — $mesNom {$planilla['anio']}", 'Estado: ' . $planilla['estado']);
        $filas[] = ExcelService::filaEncabezado(['Empleado', 'DUI', 'Cargo', 'Salario', 'Aguinaldo', 'Quincena 25', 'ISSS (3%)', 'AFP (7.25%)', 'Renta', 'Líquido', 'ISSS Pat.', 'AFP Pat.', 'INSAFORP']);

        $t = array_fill(0, 10, 0.0);
        foreach ($detalle as $d) {
            $vals = [
                (float) $d['salario'], (float) $d['aguinaldo'], (float) $d['quincena25'],
                (float) $d['isss_laboral'], (float) $d['afp_laboral'], (float) $d['renta'],
                (float) $d['liquido'], (float) $d['isss_patronal'], (float) $d['afp_patronal'], (float) $d['insaforp'],
            ];
            foreach ($vals as $i => $v) $t[$i] += $v;
            $filas[] = [
                ExcelService::celda($d['apellidos'] . ', ' . $d['nombres'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($d['dui'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($d['cargo'], ExcelService::S_TEXT, 's'),
                ExcelService::celda($vals[0], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[1], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[2], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[3], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[4], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[5], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[6], ExcelService::S_MONEY_SEC, 'n'),
                ExcelService::celda($vals[7], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[8], ExcelService::S_MONEY, 'n'),
                ExcelService::celda($vals[9], ExcelService::S_MONEY, 'n'),
            ];
        }
        $totRow = [
            ExcelService::celda('TOTALES (' . count($detalle) . ' empleados)', ExcelService::S_TOTAL),
            ExcelService::celda('', ExcelService::S_TOTAL),
            ExcelService::celda('', ExcelService::S_TOTAL),
        ];
        foreach ($t as $v) {
            $totRow[] = ExcelService::celda(round($v, 2), ExcelService::S_MONEY_TOT, 'n');
        }
        $filas[] = $totRow;

        Auditoria::registrar('Planillas', 'EXPORTAR_EXCEL', "Planilla $mesNom {$planilla['anio']}");
        ExcelService::descargar("Planilla_{$planilla['anio']}_{$planilla['mes']}", [
            ['nombre' => 'Planilla', 'ancho' => [30, 14, 24, 13, 13, 13, 12, 13, 12, 14, 12, 12, 12], 'filas' => $filas],
        ]);
    }

    public function aprobar(): void
    {
        $this->authorize('planillas.aprobar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $plan = $this->orFail(Planilla::find($id, $empId));
        $res = Planilla::aprobar($id, $empId, Auth::id(), true);

        $mesNom = mes_nombre((int) $plan['mes']);
        Auditoria::registrar('Planillas', 'APROBAR', "Planilla #$id ($mesNom {$plan['anio']}) aprobada" . ($res['contabilizada'] ? ' y contabilizada por ' . money($res['total_gastos']) : ''));

        if ($res['contabilizada'] && $res['movimientos'] > 0) {
            flash('success', "Planilla aprobada y contabilizada automáticamente en Gastos ({$res['movimientos']} movimientos por " . money($res['total_gastos']) . ').');
        } elseif ($res['contabilizada']) {
            flash('success', 'Planilla aprobada (sus gastos ya estaban registrados).');
        } else {
            flash('warning', 'Planilla aprobada, pero no se registraron gastos automáticamente: ' . $res['motivo']);
        }
        $this->redirect('planilla/ver', ['id' => $id]);
    }

    public function eliminar(): void
    {
        $this->authorize('planillas.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $this->orFail(Planilla::find($id, $empId));
        if (Planilla::eliminarBorrador($id, $empId)) {
            Auditoria::registrar('Planillas', 'ELIMINAR', "Planilla borrador #$id eliminada");
            flash('success', 'Borrador de planilla eliminado.');
        } else {
            flash('danger', 'No se puede eliminar una planilla ya aprobada.');
        }
        $this->redirect('planilla/index');
    }
}
