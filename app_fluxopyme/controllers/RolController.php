<?php
declare(strict_types=1);

final class RolController extends Controller
{
    protected bool $requiereEmpresa = false;

    public function index(): void
    {
        $this->authorize('roles.gestionar');
        $this->view('roles/index', [
            'titulo' => 'Roles y permisos',
            'subtitulo' => 'Control de acceso basado en roles (RBAC)',
            'roles'  => Rol::listar(),
        ]);
    }

    public function crear(): void
    {
        $this->authorize('roles.gestionar');
        $this->view('roles/form', [
            'titulo'       => 'Nuevo rol',
            'item'         => ['nombre' => '', 'descripcion' => ''],
            'modulos'      => Rol::permisosPorModulo(),
            'seleccionados'=> [],
            'esNuevo'      => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('roles.gestionar');
        $this->requirePost();

        $nombre = (string) $this->input('nombre', '');
        $desc   = (string) $this->input('descripcion', '');
        $errores = Validator::make(['nombre' => $nombre, 'descripcion' => $desc], [
            'nombre' => 'required|max:50', 'descripcion' => 'max:255',
        ]);
        if (!$errores && (int) DB::value('SELECT COUNT(*) FROM roles WHERE nombre = ?', [$nombre]) > 0) {
            $errores['nombre'] = 'Ya existe un rol con ese nombre.';
        }
        if ($errores) {
            $this->backWithErrors($errores, 'rol/crear');
        }
        $permisos = is_array($_POST['permisos'] ?? null) ? $_POST['permisos'] : [];
        $id = Rol::crear($nombre, $desc, $permisos);
        Auditoria::registrar('Roles', 'CREAR', "Rol #$id creado: $nombre (" . count($permisos) . ' permisos)');
        flash('success', 'Rol creado correctamente.');
        $this->redirect('rol/index');
    }

    public function editar(): void
    {
        $this->authorize('roles.gestionar');
        $item = $this->orFail(Rol::find($this->queryInt('id')));
        $this->view('roles/form', [
            'titulo'       => 'Editar rol: ' . $item['nombre'],
            'item'         => $item,
            'modulos'      => Rol::permisosPorModulo(),
            'seleccionados'=> Rol::permisosIds((int) $item['id_rol']),
            'esNuevo'      => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('roles.gestionar');
        $this->requirePost();
        $id = $this->inputInt('id');
        $rol = $this->orFail(Rol::find($id));

        $nombre = (string) $this->input('nombre', '');
        $desc   = (string) $this->input('descripcion', '');
        $errores = Validator::make(['nombre' => $nombre, 'descripcion' => $desc], [
            'nombre' => 'required|max:50', 'descripcion' => 'max:255',
        ]);
        if (!$errores && (int) DB::value('SELECT COUNT(*) FROM roles WHERE nombre = ? AND id_rol <> ?', [$nombre, $id]) > 0) {
            $errores['nombre'] = 'Ya existe otro rol con ese nombre.';
        }
        if ($errores) {
            $this->backWithErrors($errores, 'rol/editar', ['id' => $id]);
        }
        $permisos = is_array($_POST['permisos'] ?? null) ? $_POST['permisos'] : [];
        // Proteger el rol Administrador para que no pierda gestión de roles/usuarios
        if ((int) $rol['id_rol'] === 1) {
            $obligatorios = DB::column("SELECT id_permiso FROM permisos WHERE clave IN ('roles.gestionar','usuarios.gestionar')");
            $permisos = array_merge($permisos, $obligatorios);
        }
        Rol::actualizar($id, $nombre, $desc, $permisos);
        Auth::refresh();
        Auditoria::registrar('Roles', 'EDITAR', "Rol #$id actualizado: $nombre");
        flash('success', 'Permisos del rol actualizados.');
        $this->redirect('rol/index');
    }

    public function eliminar(): void
    {
        $this->authorize('roles.gestionar');
        $this->requirePost();
        $id = $this->inputInt('id');
        $rol = $this->orFail(Rol::find($id));
        if (Rol::eliminar($id)) {
            Auditoria::registrar('Roles', 'ELIMINAR', "Rol #$id ({$rol['nombre']}) eliminado");
            flash('success', 'Rol eliminado.');
        } else {
            flash('danger', 'No se puede eliminar un rol base del sistema o con usuarios asignados.');
        }
        $this->redirect('rol/index');
    }
}
