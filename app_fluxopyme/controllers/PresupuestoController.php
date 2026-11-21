<?php
declare(strict_types=1);

final class PresupuestoController extends Controller
{
    public function index(): void
    {
        $this->authorize('presupuestos.ver');
        $empId = $this->empresaId();
        $this->view('presupuestos/index', [
            'titulo'       => 'Presupuestos',
            'subtitulo'    => 'Planificación anual por cuenta contable y control de ejecución vs. real',
            'presupuestos' => Presupuesto::listar($empId),
            'periodos'     => Periodo::listar($empId),
        ]);
    }

    public function crear(): void
    {
        $this->authorize('presupuestos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $idPeriodo = $this->inputInt('id_periodo');
        $nombre = (string) $this->input('nombre', '');

        $periodo = $this->orFail(Periodo::find($idPeriodo, $empId));
        if (Presupuesto::porPeriodo($idPeriodo)) {
            flash('warning', "Ya existe un presupuesto registrado para el período {$periodo['anio']}.");
            $this->redirect('presupuesto/index');
        }
        $nombre = $nombre !== '' ? mb_substr($nombre, 0, 120) : "Presupuesto {$periodo['anio']}";
        $id = Presupuesto::crear($empId, $idPeriodo, $nombre);
        Auditoria::registrar('Presupuestos', 'CREAR', "Presupuesto #$id ($nombre)");
        flash('success', 'Presupuesto creado. Ahora ingrese los montos por cuenta.');
        $this->redirect('presupuesto/editar', ['id' => $id]);
    }

    public function editar(): void
    {
        $this->authorize('presupuestos.gestionar');
        $empId = $this->empresaId();
        $pres = $this->orFail(Presupuesto::find($this->queryInt('id'), $empId));
        $this->view('presupuestos/editar', [
            'titulo'      => 'Editar ' . $pres['nombre'],
            'subtitulo'   => 'Período ' . $pres['anio'] . ' · Estado: ' . $pres['estado'],
            'presupuesto' => $pres,
            'cuentas'     => Cuenta::deMovimiento($empId, [4, 5]),
            'matriz'      => Presupuesto::matriz((int) $pres['id_presupuesto']),
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('presupuestos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $pres = $this->orFail(Presupuesto::find($id, $empId));

        $matriz = is_array($_POST['m'] ?? null) ? $_POST['m'] : [];
        Presupuesto::guardarMatriz($empId, $id, $matriz);
        Auditoria::registrar('Presupuestos', 'GUARDAR', "Presupuesto #$id ({$pres['nombre']}) actualizado");
        flash('success', 'Presupuesto guardado correctamente.');
        $this->redirect('presupuesto/comparativo', ['id' => $id]);
    }

    public function aprobar(): void
    {
        $this->authorize('presupuestos.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $pres = $this->orFail(Presupuesto::find($id, $empId));
        Presupuesto::aprobar($id, $empId);
        Auditoria::registrar('Presupuestos', 'APROBAR', "Presupuesto #$id aprobado");
        flash('success', "Presupuesto \"{$pres['nombre']}\" aprobado.");
        $this->redirect('presupuesto/index');
    }

    public function comparativo(): void
    {
        $this->authorize('presupuestos.ver');
        $empId = $this->empresaId();
        $pres = $this->orFail(Presupuesto::find($this->queryInt('id'), $empId));
        $comp = PresupuestoService::comparativo($empId, $pres);

        $this->view('presupuestos/comparativo', [
            'titulo'      => 'Ejecución presupuestaria · ' . $pres['anio'],
            'subtitulo'   => $pres['nombre'] . ' (Presupuesto vs. Transacciones reales)',
            'presupuesto' => $pres,
            'comp'        => $comp,
        ]);
    }
}
