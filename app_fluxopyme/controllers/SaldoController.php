<?php
declare(strict_types=1);

final class SaldoController extends Controller
{
    public function index(): void
    {
        $this->authorize('saldos.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $periodo = Periodo::seleccionado($empId, $this->queryInt('periodo', 0) ?: null, false);
        $cuentas = Cuenta::deMovimiento($empId);
        $saldos = $periodo ? Saldo::mapaPorPeriodo((int) $periodo['id_periodo']) : [];
        $bg = $periodo ? BalanceGeneralService::calcular($empId, (int) $periodo['id_periodo']) : null;

        $porGrupo = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
        foreach ($cuentas as $c) {
            $porGrupo[(int) $c['grupo']][] = $c;
        }

        $this->view('saldos/index', [
            'titulo'   => 'Saldos por período',
            'subtitulo'=> 'Captura de saldos contables y consolidación desde ingresos/gastos',
            'periodos' => $periodos,
            'periodo'  => $periodo,
            'porGrupo' => $porGrupo,
            'saldos'   => $saldos,
            'bg'       => $bg,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('saldos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $idPeriodo = $this->inputInt('id_periodo');
        $periodo = $this->orFail(Periodo::find($idPeriodo, $empId));
        if (!Periodo::estaAbierto($periodo)) {
            flash('danger', 'No se pueden modificar saldos de un período cerrado.');
            $this->redirect('saldo/index', ['periodo' => $idPeriodo]);
        }

        $saldos = is_array($_POST['saldos'] ?? null) ? $_POST['saldos'] : [];
        $n = Saldo::guardarLote($empId, $idPeriodo, $saldos);
        Auditoria::registrar('Saldos', 'GUARDAR', "Se guardaron $n saldos para el período {$periodo['anio']}");

        $bg = BalanceGeneralService::calcular($empId, $idPeriodo);
        if ($bg['tiene_datos'] && !$bg['cuadra']) {
            flash('warning', "Saldos guardados ($n cuentas). Atención: el Balance General tiene una diferencia de " . money($bg['diferencia']) . '.');
        } else {
            flash('success', "Saldos del período {$periodo['anio']} guardados correctamente.");
        }
        $this->redirect('saldo/index', ['periodo' => $idPeriodo]);
    }

    public function consolidar(): void
    {
        $this->authorize('saldos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $idPeriodo = $this->inputInt('id_periodo');
        $periodo = $this->orFail(Periodo::find($idPeriodo, $empId));
        if (!Periodo::estaAbierto($periodo)) {
            flash('danger', 'No se puede consolidar en un período cerrado.');
            $this->redirect('saldo/index', ['periodo' => $idPeriodo]);
        }

        $n = Saldo::consolidarDesdeTransacciones($empId, $idPeriodo);
        Auditoria::registrar('Saldos', 'CONSOLIDAR', "Consolidación de transacciones en $n cuentas (período {$periodo['anio']})");
        flash('success', "Se consolidaron los ingresos y gastos del período {$periodo['anio']} en $n cuentas de resultados.");
        $this->redirect('saldo/index', ['periodo' => $idPeriodo]);
    }
}
