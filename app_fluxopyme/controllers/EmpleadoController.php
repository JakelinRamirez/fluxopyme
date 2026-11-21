<?php
declare(strict_types=1);

final class EmpleadoController extends Controller
{
    public function index(): void
    {
        $this->authorize('empleados.ver');
        $empId = $this->empresaId();
        $q = (string) $this->query('q', '');
        $empleados = Empleado::listar($empId, $q ?: null);
        $activos = array_filter($empleados, fn($e) => (int) $e['estado'] === 1);
        $masaSalarial = array_sum(array_map(fn($e) => (float) $e['salario_base'], $activos));

        $this->view('empleados/index', [
            'titulo'       => 'Empleados',
            'subtitulo'    => 'Registro de personal con datos laborales de El Salvador (DUI, ISSS, AFP)',
            'empleados'    => $empleados,
            'q'            => $q,
            'totalActivos' => count($activos),
            'masaSalarial' => $masaSalarial,
        ]);
    }

    public function crear(): void
    {
        $this->authorize('empleados.gestionar');
        $this->view('empleados/form', [
            'titulo'  => 'Nuevo empleado',
            'item'    => ['departamento' => 'ADMINISTRACION', 'fecha_ingreso' => date('Y-m-d'), 'estado' => 1],
            'esNuevo' => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('empleados.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();

        [$data, $errores] = $this->validar($empId);
        if ($errores) {
            $this->backWithErrors($errores, 'empleado/crear');
        }
        $data['id_empresa'] = $empId;
        $id = Empleado::crear($data);
        Auditoria::registrar('Empleados', 'CREAR', "Empleado #$id: {$data['nombres']} {$data['apellidos']}");
        flash('success', 'Empleado registrado correctamente.');
        $this->redirect('empleado/index');
    }

    public function editar(): void
    {
        $this->authorize('empleados.gestionar');
        $empId = $this->empresaId();
        $item = $this->orFail(Empleado::find($this->queryInt('id'), $empId));
        $this->view('empleados/form', [
            'titulo'  => 'Editar empleado',
            'item'    => $item,
            'esNuevo' => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('empleados.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $this->orFail(Empleado::find($id, $empId));

        [$data, $errores] = $this->validar($empId, $id);
        if ($errores) {
            $this->backWithErrors($errores, 'empleado/editar', ['id' => $id]);
        }
        Empleado::actualizar($id, $empId, $data);
        Auditoria::registrar('Empleados', 'EDITAR', "Empleado #$id actualizado");
        flash('success', 'Empleado actualizado.');
        $this->redirect('empleado/index');
    }

    public function cambiarEstado(): void
    {
        $this->authorize('empleados.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $emp = $this->orFail(Empleado::find($id, $empId));
        $nuevo = (int) $emp['estado'] === 1 ? 0 : 1;
        Empleado::actualizar($id, $empId, ['estado' => $nuevo]);
        Auditoria::registrar('Empleados', $nuevo ? 'ACTIVAR' : 'DESACTIVAR', "Empleado #$id: {$emp['nombres']} {$emp['apellidos']}");
        flash('success', $nuevo ? 'Empleado activado.' : 'Empleado desactivado.');
        $this->redirect('empleado/index');
    }

    private function validar(int $empId, ?int $id = null): array
    {
        $raw = [
            'nombres'       => (string) $this->input('nombres', ''),
            'apellidos'     => (string) $this->input('apellidos', ''),
            'dui'           => (string) $this->input('dui', ''),
            'nup_afp'       => (string) $this->input('nup_afp', ''),
            'numero_isss'   => (string) $this->input('numero_isss', ''),
            'cargo'         => (string) $this->input('cargo', ''),
            'departamento'  => (string) $this->input('departamento', 'ADMINISTRACION'),
            'salario_base'  => (string) $this->input('salario_base', ''),
            'fecha_ingreso' => (string) $this->input('fecha_ingreso', ''),
        ];
        $errores = Validator::make($raw, [
            'nombres'       => 'required|max:80',
            'apellidos'     => 'required|max:80',
            'dui'           => 'required|dui',
            'nup_afp'       => 'max:12',
            'numero_isss'   => 'max:9',
            'cargo'         => 'required|max:80',
            'departamento'  => 'required|in:ADMINISTRACION,VENTAS,OPERACIONES',
            'salario_base'  => 'required|decimal|gt:0',
            'fecha_ingreso' => 'required|date',
        ], ['dui' => 'El DUI', 'salario_base' => 'El salario base', 'fecha_ingreso' => 'La fecha de ingreso']);

        if (!$errores && Empleado::existeDui($empId, $raw['dui'], $id)) {
            $errores['dui'] = 'Ya existe un empleado con ese DUI en la empresa.';
        }
        return [[
            'nombres'       => $raw['nombres'],
            'apellidos'     => $raw['apellidos'],
            'dui'           => $raw['dui'],
            'nup_afp'       => $raw['nup_afp'] ?: null,
            'numero_isss'   => $raw['numero_isss'] ?: null,
            'cargo'         => $raw['cargo'],
            'departamento'  => $raw['departamento'],
            'salario_base'  => round((float) $raw['salario_base'], 2),
            'fecha_ingreso' => $raw['fecha_ingreso'],
        ], $errores];
    }
}
