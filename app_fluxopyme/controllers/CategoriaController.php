<?php
declare(strict_types=1);

final class CategoriaController extends Controller
{
    public function index(): void
    {
        $this->authorize('categorias.ver');
        $empId = $this->empresaId();
        $tipo = (string) $this->query('tipo', '');
        $this->view('categorias/index', [
            'titulo'     => 'Categorías financieras',
            'subtitulo'  => 'Clasificación de ingresos y gastos vinculada al catálogo contable',
            'categorias' => Categoria::listar($empId, $tipo ?: null),
            'tipo'       => $tipo,
        ]);
    }

    public function crear(): void
    {
        $this->authorize('categorias.gestionar');
        $this->view('categorias/form', [
            'titulo'  => 'Nueva categoría',
            'item'    => ['tipo' => 'GASTO', 'estado' => 1],
            'cuentas' => Cuenta::deMovimiento($this->empresaId(), [4, 5]),
            'esNuevo' => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('categorias.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();

        [$data, $errores] = $this->validar($empId);
        if ($errores) {
            $this->backWithErrors($errores, 'categoria/crear');
        }
        $data['id_empresa'] = $empId;
        $id = Categoria::crear($data);
        Auditoria::registrar('Categorías', 'CREAR', "Categoría #$id: {$data['nombre']} ({$data['tipo']})");
        flash('success', 'Categoría creada correctamente.');
        $this->redirect('categoria/index');
    }

    public function editar(): void
    {
        $this->authorize('categorias.gestionar');
        $empId = $this->empresaId();
        $item = $this->orFail(Categoria::find($this->queryInt('id'), $empId));
        $this->view('categorias/form', [
            'titulo'  => 'Editar categoría',
            'item'    => $item,
            'cuentas' => Cuenta::deMovimiento($empId, [4, 5]),
            'esNuevo' => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('categorias.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $this->orFail(Categoria::find($id, $empId));

        [$data, $errores] = $this->validar($empId, $id);
        if ($errores) {
            $this->backWithErrors($errores, 'categoria/editar', ['id' => $id]);
        }
        Categoria::actualizar($id, $empId, $data);
        Auditoria::registrar('Categorías', 'EDITAR', "Categoría #$id actualizada: {$data['nombre']}");
        flash('success', 'Categoría actualizada.');
        $this->redirect('categoria/index');
    }

    public function cambiarEstado(): void
    {
        $this->authorize('categorias.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $cat = $this->orFail(Categoria::find($id, $empId));
        $nuevo = (int) $cat['estado'] === 1 ? 0 : 1;
        Categoria::actualizar($id, $empId, ['estado' => $nuevo]);
        Auditoria::registrar('Categorías', $nuevo ? 'ACTIVAR' : 'DESACTIVAR', "Categoría #$id: {$cat['nombre']}");
        flash('success', $nuevo ? 'Categoría activada.' : 'Categoría desactivada.');
        $this->redirect('categoria/index');
    }

    private function validar(int $empId, ?int $id = null): array
    {
        $raw = [
            'nombre'      => (string) $this->input('nombre', ''),
            'tipo'        => (string) $this->input('tipo', ''),
            'id_cuenta'   => (string) $this->input('id_cuenta', ''),
            'descripcion' => (string) $this->input('descripcion', ''),
        ];
        $errores = Validator::make($raw, [
            'nombre'      => 'required|max:100',
            'tipo'        => 'required|in:INGRESO,GASTO',
            'id_cuenta'   => 'int|gt:0',
            'descripcion' => 'max:255',
        ], ['nombre' => 'El nombre', 'tipo' => 'El tipo', 'id_cuenta' => 'La cuenta contable']);

        if (!$errores && Categoria::existeNombre($empId, $raw['tipo'], $raw['nombre'], $id)) {
            $errores['nombre'] = 'Ya existe una categoría con ese nombre y tipo.';
        }
        $idCuenta = $raw['id_cuenta'] !== '' ? (int) $raw['id_cuenta'] : null;
        if ($idCuenta !== null) {
            $cta = Cuenta::find($idCuenta, $empId);
            $grupoEsperado = $raw['tipo'] === 'INGRESO' ? 4 : 5;
            if (!$cta || (int) $cta['acepta_movimiento'] !== 1 || (int) $cta['grupo'] !== $grupoEsperado) {
                $errores['id_cuenta'] = "Seleccione una cuenta de movimiento del grupo $grupoEsperado.";
            }
        }
        return [[
            'nombre'      => $raw['nombre'],
            'tipo'        => $raw['tipo'],
            'id_cuenta'   => $idCuenta,
            'descripcion' => $raw['descripcion'] ?: null,
        ], $errores];
    }
}
