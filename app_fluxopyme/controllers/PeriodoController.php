<?php
declare(strict_types=1);

final class PeriodoController extends Controller
{
    public function index(): void
    {
        $this->authorize('periodos.ver');
        $empId = $this->empresaId();
        $this->view('periodos/index', [
            'titulo'   => 'Períodos fiscales',
            'subtitulo'=> 'Apertura y cierre de ejercicios fiscales (1 de enero al 31 de diciembre)',
            'periodos' => Periodo::listar($empId),
        ]);
    }

    public function crear(): void
    {
        $this->authorize('periodos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $anio = $this->inputInt('anio', (int) date('Y'));
        if ($anio < 2000 || $anio > 2100) {
            flash('danger', 'Ingrese un año fiscal válido.');
            $this->redirect('periodo/index');
        }
        if (Periodo::porAnio($empId, $anio)) {
            flash('warning', "El período fiscal $anio ya existe para esta empresa.");
            $this->redirect('periodo/index');
        }
        Periodo::crear($empId, $anio);
        Auditoria::registrar('Períodos', 'CREAR', "Período fiscal $anio creado");
        flash('success', "Período fiscal $anio creado y abierto.");
        $this->redirect('periodo/index');
    }

    public function cerrar(): void
    {
        $this->authorize('periodos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $p = $this->orFail(Periodo::find($id, $empId));
        DB::exec("UPDATE periodos_fiscales SET estado = 'CERRADO' WHERE id_periodo = ? AND id_empresa = ?", [$id, $empId]);
        Auditoria::registrar('Períodos', 'CERRAR', "Período {$p['anio']} cerrado");
        flash('warning', "Período fiscal {$p['anio']} cerrado. No se admiten nuevas modificaciones.");
        $this->redirect('periodo/index');
    }

    public function reabrir(): void
    {
        $this->authorize('periodos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $p = $this->orFail(Periodo::find($id, $empId));
        DB::exec("UPDATE periodos_fiscales SET estado = 'ABIERTO' WHERE id_periodo = ? AND id_empresa = ?", [$id, $empId]);
        Auditoria::registrar('Períodos', 'REABRIR', "Período {$p['anio']} reabierto");
        flash('success', "Período fiscal {$p['anio']} reabierto.");
        $this->redirect('periodo/index');
    }
}
