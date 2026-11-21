<?php
declare(strict_types=1);

final class EmpresaController extends Controller
{
    protected bool $requiereEmpresa = false;

    public function index(): void
    {
        // Solo el Administrador General puede ver el directorio de todas las empresas inscritas
        $this->authorize('empresas.gestionar');
        $q = (string) $this->query('q', '');
        $empresas = Empresa::listar($q ?: null);
        $this->view('empresas/index', [
            'titulo'   => 'Empresas registradas',
            'subtitulo'=> 'Gestión multi-empresa (NIT, NRC, sector económico y períodos)',
            'empresas' => $empresas,
            'q'        => $q,
        ]);
    }

    public function cambiar(): void
    {
        $this->requirePost();
        $id = $this->inputInt('id_empresa');
        if (Auth::setEmpresa($id)) {
            $emp = Empresa::find($id);
            flash('info', 'Empresa activa cambiada a: ' . ($emp['nombre_comercial'] ?? ''));
        } else {
            flash('danger', 'No tiene acceso a la empresa seleccionada.');
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref && str_starts_with($ref, BASE_URL)) {
            header('Location: ' . $ref);
            exit;
        }
        $this->redirect('dashboard/index');
    }

    public function crear(): void
    {
        $this->authorize('empresas.gestionar');
        $this->view('empresas/form', [
            'titulo'   => 'Registrar nueva empresa',
            'subtitulo'=> 'Se creará automáticamente el catálogo de cuentas, categorías base y período fiscal',
            'item'     => ['tipo_contribuyente' => 'PEQUEÑO', 'capital_social' => '10000.00', 'aplica_reserva_legal' => 1, 'estado' => 1],
            'sectores' => Empresa::sectores(),
            'esNuevo'  => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('empresas.gestionar');
        $this->requirePost();

        [$data, $errores] = $this->validar();
        if ($errores) {
            $this->backWithErrors($errores, 'empresa/crear');
        }
        $id = Empresa::crear($data, (int) date('Y'));
        // Asignar al usuario actual si no es admin (el admin ve todas)
        Empresa::asignarUsuarios($id, [Auth::id()]);
        Auth::refresh();
        Auth::setEmpresa($id);
        Auditoria::registrar('Empresas', 'CREAR', "Empresa #$id: {$data['razon_social']} (NIT {$data['nit']})");
        flash('success', "Empresa \"{$data['nombre_comercial']}\" creada con catálogo contable, categorías y período " . date('Y') . '.');
        $this->redirect('empresa/index');
    }

    public function editar(): void
    {
        $this->authorize('empresas.gestionar');
        $item = $this->orFail(Empresa::find($this->queryInt('id')));
        $this->view('empresas/form', [
            'titulo'   => 'Editar empresa',
            'item'     => $item,
            'sectores' => Empresa::sectores(),
            'esNuevo'  => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('empresas.gestionar');
        $this->requirePost();
        $id = $this->inputInt('id');
        $this->orFail(Empresa::find($id));

        [$data, $errores] = $this->validar($id);
        if ($errores) {
            $this->backWithErrors($errores, 'empresa/editar', ['id' => $id]);
        }
        Empresa::actualizar($id, $data);
        Auth::refresh();
        Auditoria::registrar('Empresas', 'EDITAR', "Empresa #$id actualizada: {$data['nombre_comercial']}");
        flash('success', 'Datos de la empresa actualizados.');
        $this->redirect('empresa/index');
    }

    public function usuarios(): void
    {
        $this->authorize('empresas.gestionar');
        $emp = $this->orFail(Empresa::find($this->queryInt('id')));
        $this->view('empresas/usuarios', [
            'titulo'    => 'Usuarios de ' . $emp['nombre_comercial'],
            'empresa'   => $emp,
            'usuarios'  => Usuario::activos(),
            'asignados' => Empresa::usuariosAsignados((int) $emp['id_empresa']),
        ]);
    }

    public function guardarUsuarios(): void
    {
        $this->authorize('empresas.gestionar');
        $this->requirePost();
        $id = $this->inputInt('id');
        $emp = $this->orFail(Empresa::find($id));
        $ids = is_array($_POST['usuarios'] ?? null) ? $_POST['usuarios'] : [];
        Empresa::asignarUsuarios($id, $ids);
        Auditoria::registrar('Empresas', 'ASIGNAR_USUARIOS', "Usuarios actualizados para {$emp['nombre_comercial']}");
        flash('success', 'Asignación de usuarios actualizada.');
        $this->redirect('empresa/index');
    }

    private function validar(?int $id = null): array
    {
        $raw = [
            'id_sector'            => (string) $this->input('id_sector', ''),
            'razon_social'         => (string) $this->input('razon_social', ''),
            'nombre_comercial'     => (string) $this->input('nombre_comercial', ''),
            'nit'                  => (string) $this->input('nit', ''),
            'nrc'                  => (string) $this->input('nrc', ''),
            'actividad_economica'  => (string) $this->input('actividad_economica', ''),
            'tipo_contribuyente'   => (string) $this->input('tipo_contribuyente', 'PEQUEÑO'),
            'direccion'            => (string) $this->input('direccion', ''),
            'municipio'            => (string) $this->input('municipio', ''),
            'telefono'             => (string) $this->input('telefono', ''),
            'email'                => (string) $this->input('email', ''),
            'capital_social'       => (string) $this->input('capital_social', '0'),
            'aplica_reserva_legal' => $this->input('aplica_reserva_legal') ? '1' : '0',
            'estado'               => $id === null ? '1' : ($this->input('estado') ? '1' : '0'),
        ];
        $errores = Validator::make($raw, [
            'id_sector'           => 'required|int|gt:0',
            'razon_social'        => 'required|max:150',
            'nombre_comercial'    => 'required|max:150',
            'nit'                 => 'required|nit',
            'nrc'                 => 'nrc',
            'actividad_economica' => 'max:150',
            'tipo_contribuyente'  => 'required|in:PEQUEÑO,MEDIANO,GRANDE',
            'direccion'           => 'max:255',
            'municipio'           => 'max:80',
            'telefono'            => 'telefono',
            'email'               => 'email|max:150',
            'capital_social'      => 'required|decimal|gte:0',
        ], ['id_sector' => 'El sector', 'nit' => 'El NIT', 'nrc' => 'El NRC']);

        if (!$errores) {
            $dup = $id !== null
                ? DB::value('SELECT COUNT(*) FROM empresas WHERE nit = ? AND id_empresa <> ?', [$raw['nit'], $id])
                : DB::value('SELECT COUNT(*) FROM empresas WHERE nit = ?', [$raw['nit']]);
            if ((int) $dup > 0) {
                $errores['nit'] = 'Ya existe una empresa registrada con ese NIT.';
            }
        }

        return [[
            'id_sector'            => (int) $raw['id_sector'],
            'razon_social'         => $raw['razon_social'],
            'nombre_comercial'     => $raw['nombre_comercial'],
            'nit'                  => $raw['nit'],
            'nrc'                  => $raw['nrc'] ?: null,
            'actividad_economica'  => $raw['actividad_economica'] ?: null,
            'tipo_contribuyente'   => $raw['tipo_contribuyente'],
            'direccion'            => $raw['direccion'] ?: null,
            'municipio'            => $raw['municipio'] ?: null,
            'telefono'             => $raw['telefono'] ?: null,
            'email'                => $raw['email'] ?: null,
            'capital_social'       => round((float) $raw['capital_social'], 2),
            'aplica_reserva_legal' => (int) $raw['aplica_reserva_legal'],
            'estado'               => (int) $raw['estado'],
        ], $errores];
    }
}
