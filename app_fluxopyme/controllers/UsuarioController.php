<?php
declare(strict_types=1);

/**
 * Gestión de usuarios con dos niveles de alcance:
 * - Administrador General (usuarios.gestionar): ve y administra todos los usuarios y todas las empresas.
 * - Administrador de Empresa (usuarios.empresa): administra únicamente usuarios internos de SU empresa
 *   y solo puede asignar roles operativos (Contador, Analista, RR. HH., Consultor).
 */
final class UsuarioController extends Controller
{
    protected bool $requiereEmpresa = false;

    private function exigirAcceso(): bool
    {
        if (Auth::can('usuarios.gestionar')) {
            return true; // modo global (Admin General)
        }
        if (Auth::can('usuarios.empresa')) {
            Auth::requireEmpresa();
            return false; // modo acotado a la empresa activa
        }
        Auditoria::registrar('Seguridad', 'ACCESO_DENEGADO', 'Acceso denegado a gestión de usuarios');
        View::error(403);
        exit;
    }

    private function rolesPermitidos(bool $esGlobal): array
    {
        $todos = Rol::listar();
        if ($esGlobal) {
            return $todos;
        }
        // Admin de empresa no puede asignar Admin General (1) ni Admin de Empresa (2)
        return array_values(array_filter($todos, fn($r) => !in_array((int) $r['id_rol'], [1, 2], true)));
    }

    private function asegurarObjetivoEnEmpresa(array $objetivo, int $empId): void
    {
        if ((int) $objetivo['id_rol'] === 1 || (int) $objetivo['id_rol'] === 2 || !Usuario::perteneceAEmpresa((int) $objetivo['id_usuario'], $empId)) {
            View::error(403, 'Solo puede administrar usuarios operativos pertenecientes a su empresa.');
            exit;
        }
    }

    public function index(): void
    {
        $esGlobal = $this->exigirAcceso();
        $q = (string) $this->query('q', '');
        $empId = $esGlobal ? null : $this->empresaId();
        $empNombre = !$esGlobal ? (Auth::empresa()['nombre_comercial'] ?? '') : '';

        $this->view('usuarios/index', [
            'titulo'    => $esGlobal ? 'Gestión de usuarios' : 'Usuarios de ' . $empNombre,
            'subtitulo' => $esGlobal
                ? 'Administración global de cuentas, roles y acceso multi-empresa'
                : 'Agregue y administre contadores, analistas, RR. HH. y consultores para su empresa',
            'usuarios'  => Usuario::listar($q ?: null, $empId),
            'q'         => $q,
            'esGlobal'  => $esGlobal,
        ]);
    }

    public function crear(): void
    {
        $esGlobal = $this->exigirAcceso();
        $roles = $this->rolesPermitidos($esGlobal);

        $this->view('usuarios/form', [
            'titulo'    => $esGlobal ? 'Nuevo usuario' : 'Nuevo usuario de la empresa',
            'item'      => ['id_rol' => $roles[0]['id_rol'] ?? 3, 'estado' => 1],
            'roles'     => $roles,
            'empresas'  => $esGlobal ? Empresa::listar() : [],
            'asignadas' => $esGlobal ? [] : [$this->empresaId()],
            'esNuevo'   => true,
            'esGlobal'  => $esGlobal,
        ]);
    }

    public function guardar(): void
    {
        $esGlobal = $this->exigirAcceso();
        $this->requirePost();

        $raw = [
            'nombre'   => (string) $this->input('nombre', ''),
            'email'    => mb_strtolower((string) $this->input('email', '')),
            'id_rol'   => (string) $this->input('id_rol', ''),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
        $errores = Validator::make($raw, [
            'nombre'   => 'required|max:120',
            'email'    => 'required|email|max:150',
            'id_rol'   => 'required|int|gt:0',
            'password' => 'required|password',
        ], ['id_rol' => 'El rol', 'password' => 'La contraseña']);

        $rolesIdsValidos = array_map(fn($r) => (int) $r['id_rol'], $this->rolesPermitidos($esGlobal));
        if (!$errores && !in_array((int) $raw['id_rol'], $rolesIdsValidos, true)) {
            $errores['id_rol'] = 'No tiene autorización para asignar el rol seleccionado.';
        }
        if (!$errores && Usuario::porEmail($raw['email'])) {
            $errores['email'] = 'Ya existe un usuario con ese correo electrónico.';
        }
        if ($errores) {
            $this->backWithErrors($errores, 'usuario/crear');
        }

        // Si es Admin de Empresa, siempre se vincula estrictamente a SU empresa
        $empresas = $esGlobal
            ? (is_array($_POST['empresas'] ?? null) ? $_POST['empresas'] : [])
            : [$this->empresaId()];

        $id = Usuario::crear([
            'id_rol'        => (int) $raw['id_rol'],
            'nombre'        => $raw['nombre'],
            'email'         => $raw['email'],
            'password_hash' => password_hash($raw['password'], PASSWORD_DEFAULT),
            'estado'        => 1,
        ], $empresas);

        Auditoria::registrar('Usuarios', 'CREAR', "Usuario #$id creado: {$raw['email']} (rol #{$raw['id_rol']})");
        flash('success', 'Usuario creado correctamente.');
        $this->redirect('usuario/index');
    }

    public function editar(): void
    {
        $esGlobal = $this->exigirAcceso();
        $item = $this->orFail(Usuario::find($this->queryInt('id')));
        if (!$esGlobal) {
            $this->asegurarObjetivoEnEmpresa($item, $this->empresaId());
        }

        $this->view('usuarios/form', [
            'titulo'    => 'Editar usuario',
            'item'      => $item,
            'roles'     => $this->rolesPermitidos($esGlobal),
            'empresas'  => $esGlobal ? Empresa::listar() : [],
            'asignadas' => Usuario::empresasAsignadas((int) $item['id_usuario']),
            'esNuevo'   => false,
            'esGlobal'  => $esGlobal,
        ]);
    }

    public function actualizar(): void
    {
        $esGlobal = $this->exigirAcceso();
        $this->requirePost();
        $id = $this->inputInt('id');
        $actual = $this->orFail(Usuario::find($id));
        if (!$esGlobal) {
            $this->asegurarObjetivoEnEmpresa($actual, $this->empresaId());
        }

        $raw = [
            'nombre'   => (string) $this->input('nombre', ''),
            'email'    => mb_strtolower((string) $this->input('email', '')),
            'id_rol'   => (string) $this->input('id_rol', ''),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
        $errores = Validator::make($raw, [
            'nombre'   => 'required|max:120',
            'email'    => 'required|email|max:150',
            'id_rol'   => 'required|int|gt:0',
            'password' => 'password',
        ], ['id_rol' => 'El rol', 'password' => 'La contraseña']);

        $rolesIdsValidos = array_map(fn($r) => (int) $r['id_rol'], $this->rolesPermitidos($esGlobal));
        if (!$errores && !in_array((int) $raw['id_rol'], $rolesIdsValidos, true)) {
            $errores['id_rol'] = 'No tiene autorización para asignar el rol seleccionado.';
        }
        if (!$errores && Usuario::porEmail($raw['email'], $id)) {
            $errores['email'] = 'Ya existe otro usuario con ese correo electrónico.';
        }
        if ($errores) {
            $this->backWithErrors($errores, 'usuario/editar', ['id' => $id]);
        }

        $data = [
            'nombre' => $raw['nombre'],
            'email'  => $raw['email'],
            'id_rol' => (int) $raw['id_rol'],
        ];
        if ($raw['password'] !== '') {
            $data['password_hash'] = password_hash($raw['password'], PASSWORD_DEFAULT);
            $data['intentos_fallidos'] = 0;
            $data['bloqueado_hasta'] = null;
        }
        $empresas = $esGlobal ? (is_array($_POST['empresas'] ?? null) ? $_POST['empresas'] : []) : null;
        Usuario::actualizar($id, $data, $empresas);
        Auditoria::registrar('Usuarios', 'EDITAR', "Usuario #$id ({$actual['email']}) actualizado");
        flash('success', 'Usuario actualizado.');
        $this->redirect('usuario/index');
    }

    public function cambiarEstado(): void
    {
        $esGlobal = $this->exigirAcceso();
        $this->requirePost();
        $id = $this->inputInt('id');
        if ($id === Auth::id()) {
            flash('danger', 'No puede desactivar su propia cuenta.');
            $this->redirect('usuario/index');
        }
        $u = $this->orFail(Usuario::find($id));
        if (!$esGlobal) {
            $this->asegurarObjetivoEnEmpresa($u, $this->empresaId());
        }
        $nuevo = (int) $u['estado'] === 1 ? 0 : 1;
        Usuario::actualizar($id, ['estado' => $nuevo, 'intentos_fallidos' => 0, 'bloqueado_hasta' => null]);
        Auditoria::registrar('Usuarios', $nuevo ? 'ACTIVAR' : 'DESACTIVAR', "Usuario #$id: {$u['email']}");
        flash('success', $nuevo ? 'Usuario activado.' : 'Usuario desactivado.');
        $this->redirect('usuario/index');
    }
}
