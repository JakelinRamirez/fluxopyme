<?php
declare(strict_types=1);

final class ProyeccionController extends Controller
{
    public function index(): void
    {
        $this->authorize('proyecciones.ver');
        $empId = $this->empresaId();
        $this->view('proyecciones/index', [
            'titulo'       => 'Proyecciones financieras',
            'subtitulo'    => 'Escenarios pesimista, base y optimista (1–5 años)',
            'proyecciones' => Proyeccion::listar($empId),
            'periodos'     => Periodo::listar($empId),
        ]);
    }

    public function crear(): void
    {
        $this->authorize('proyecciones.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();

        $raw = [
            'nombre'              => (string) $this->input('nombre', ''),
            'anio_base'           => (string) $this->input('anio_base', ''),
            'periodos'            => (string) $this->input('periodos', '3'),
            'metodo'              => (string) $this->input('metodo', 'PORCENTAJE'),
            'tasa_crecimiento'    => (string) $this->input('tasa_crecimiento', '8'),
            'variacion_escenario' => (string) $this->input('variacion_escenario', '5'),
        ];
        $errores = Validator::make($raw, [
            'nombre'              => 'required|max:120',
            'anio_base'           => 'required|int|gte:2000|lte:2100',
            'periodos'            => 'required|int|gte:1|lte:5',
            'metodo'              => 'required|in:PORCENTAJE,TENDENCIA',
            'tasa_crecimiento'    => 'required|decimal|gte:-50|lte:200',
            'variacion_escenario' => 'required|decimal|gte:1|lte:50',
        ]);
        if ($errores) {
            $this->backWithErrors($errores, 'proyeccion/index');
        }

        $id = Proyeccion::crear([
            'id_empresa'          => $empId,
            'nombre'              => $raw['nombre'],
            'anio_base'           => (int) $raw['anio_base'],
            'periodos'            => (int) $raw['periodos'],
            'metodo'              => $raw['metodo'],
            'tasa_crecimiento'    => round((float) $raw['tasa_crecimiento'], 2),
            'variacion_escenario' => round((float) $raw['variacion_escenario'], 2),
            'id_usuario'          => Auth::id(),
        ]);
        Auditoria::registrar('Proyecciones', 'CREAR', "Proyección #$id: {$raw['nombre']}");
        flash('success', 'Proyección generada.');
        $this->redirect('proyeccion/ver', ['id' => $id]);
    }

    public function ver(): void
    {
        $this->authorize('proyecciones.ver');
        $empId = $this->empresaId();
        $proy = $this->orFail(Proyeccion::find($this->queryInt('id'), $empId));
        $resultado = ProyeccionService::calcular($empId, $proy);

        $this->view('proyecciones/ver', [
            'titulo'     => $proy['nombre'],
            'subtitulo'  => "Año base {$proy['anio_base']} · {$proy['periodos']} años · Método " . ($resultado['metodo_efectivo'] === 'TENDENCIA' ? 'Tendencia lineal' : 'Porcentaje de crecimiento'),
            'proyeccion' => $proy,
            'resultado'  => $resultado,
        ]);
    }

    public function eliminar(): void
    {
        $this->authorize('proyecciones.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $proy = $this->orFail(Proyeccion::find($id, $empId));
        Proyeccion::eliminar($id, $empId);
        Auditoria::registrar('Proyecciones', 'ELIMINAR', "Proyección #$id ({$proy['nombre']}) eliminada");
        flash('success', 'Proyección eliminada.');
        $this->redirect('proyeccion/index');
    }
}
