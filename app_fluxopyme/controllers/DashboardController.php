<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->authorize('dashboard.ver');
        $empId = $this->empresaId();
        $periodos = Periodo::listar($empId);
        $anio = $this->queryInt('anio', (int) ($periodos[0]['anio'] ?? date('Y')));

        $filtroAnio = ['desde' => "$anio-01-01", 'hasta' => "$anio-12-31"];
        $resumen = Transaccion::resumenFinanciero($empId, $filtroAnio);
        $mensual = Transaccion::resumenMensual($empId, $anio);
        $gastosCat = Transaccion::resumenPorCategoria($empId, $filtroAnio, 'GASTO');
        $ingresosCat = Transaccion::resumenPorCategoria($empId, $filtroAnio, 'INGRESO');
        $recientes = Transaccion::recientes($empId, 8);

        // Último período con estados financieros para mostrar resumen ejecutivo
        $ultimoConSaldos = Periodo::seleccionado($empId, null, true);
        $bg = $ultimoConSaldos ? BalanceGeneralService::calcular($empId, (int) $ultimoConSaldos['id_periodo']) : null;
        $er = $ultimoConSaldos ? EstadoResultadosService::calcular($empId, (int) $ultimoConSaldos['id_periodo']) : null;

        $this->view('dashboard/index', [
            'titulo'          => 'Panel financiero',
            'subtitulo'       => 'Resumen operativo y resultados · Año ' . $anio,
            'anio'            => $anio,
            'periodos'        => $periodos,
            'resumen'         => $resumen,
            'mensual'         => $mensual,
            'gastosCat'       => $gastosCat,
            'ingresosCat'     => $ingresosCat,
            'recientes'       => $recientes,
            'ultimoConSaldos' => $ultimoConSaldos,
            'bg'              => $bg,
            'er'              => $er,
        ]);
    }
}
