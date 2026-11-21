<?php
declare(strict_types=1);

final class CatalogoController extends Controller
{
    public function index(): void
    {
        $this->authorize('catalogo.ver');
        $empId = $this->empresaId();
        $grupo = $this->queryInt('grupo', 0) ?: null;
        $this->view('catalogo/index', [
            'titulo'  => 'Catálogo de cuentas',
            'subtitulo' => 'Estructura contable jerárquica (NIIF para las PYMES)',
            'cuentas' => Cuenta::listar($empId, $grupo),
            'grupo'   => $grupo,
        ]);
    }

    public function crear(): void
    {
        $this->authorize('catalogo.gestionar');
        $empId = $this->empresaId();
        $this->view('catalogo/form', [
            'titulo'  => 'Nueva cuenta contable',
            'item'    => ['naturaleza' => 'DEUDORA', 'acepta_movimiento' => 1, 'rubro' => ''],
            'padres'  => Cuenta::agrupadoras($empId),
            'esNuevo' => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('catalogo.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();

        [$data, $errores] = $this->validar($empId);
        if ($errores) {
            $this->backWithErrors($errores, 'catalogo/crear');
        }
        $data['id_empresa'] = $empId;
        $id = Cuenta::crear($data);
        Auditoria::registrar('Catálogo', 'CREAR', "Cuenta {$data['codigo']} - {$data['nombre']} (#$id)");
        flash('success', 'Cuenta contable creada.');
        $this->redirect('catalogo/index', ['grupo' => $data['grupo']]);
    }

    public function editar(): void
    {
        $this->authorize('catalogo.gestionar');
        $empId = $this->empresaId();
        $item = $this->orFail(Cuenta::find($this->queryInt('id'), $empId));
        $this->view('catalogo/form', [
            'titulo'  => 'Editar cuenta ' . $item['codigo'],
            'item'    => $item,
            'padres'  => Cuenta::agrupadoras($empId),
            'esNuevo' => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('catalogo.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $actual = $this->orFail(Cuenta::find($id, $empId));

        [$data, $errores] = $this->validar($empId, $id);
        if ($errores) {
            $this->backWithErrors($errores, 'catalogo/editar', ['id' => $id]);
        }
        if ((int) $actual['acepta_movimiento'] === 0 && $data['acepta_movimiento'] === 1 && Cuenta::tieneHijosActivos($id)) {
            $this->backWithErrors(['acepta_movimiento' => 'No puede marcar como cuenta de movimiento porque tiene subcuentas activas.'], 'catalogo/editar', ['id' => $id]);
        }
        Cuenta::actualizar($id, $empId, $data);
        Auditoria::registrar('Catálogo', 'EDITAR', "Cuenta {$data['codigo']} actualizada");
        flash('success', 'Cuenta actualizada.');
        $this->redirect('catalogo/index', ['grupo' => $data['grupo']]);
    }

    public function cambiarEstado(): void
    {
        $this->authorize('catalogo.gestionar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $cta = $this->orFail(Cuenta::find($id, $empId));
        if ((int) $cta['estado'] === 1 && (Cuenta::tieneHijosActivos($id) || Cuenta::tieneSaldos($id))) {
            flash('danger', 'No se puede desactivar una cuenta con subcuentas activas o saldos registrados.');
            $this->redirect('catalogo/index');
        }
        $nuevo = (int) $cta['estado'] === 1 ? 0 : 1;
        Cuenta::actualizar($id, $empId, ['estado' => $nuevo]);
        Auditoria::registrar('Catálogo', $nuevo ? 'ACTIVAR' : 'DESACTIVAR', "Cuenta {$cta['codigo']}");
        flash('success', $nuevo ? 'Cuenta activada.' : 'Cuenta desactivada.');
        $this->redirect('catalogo/index');
    }

    private function validar(int $empId, ?int $id = null): array
    {
        $raw = [
            'codigo'            => (string) $this->input('codigo', ''),
            'nombre'            => (string) $this->input('nombre', ''),
            'id_padre'          => (string) $this->input('id_padre', ''),
            'naturaleza'        => (string) $this->input('naturaleza', 'DEUDORA'),
            'rubro'             => (string) $this->input('rubro', ''),
            'acepta_movimiento' => $this->input('acepta_movimiento') ? '1' : '0',
        ];
        $errores = Validator::make($raw, [
            'codigo'     => 'required|codigo_cuenta|max:20',
            'nombre'     => 'required|max:150',
            'naturaleza' => 'required|in:DEUDORA,ACREEDORA',
        ], ['codigo' => 'El código', 'nombre' => 'El nombre']);

        if (!$errores && Cuenta::porCodigo($empId, $raw['codigo'], $id)) {
            $errores['codigo'] = 'Ya existe una cuenta con ese código en la empresa.';
        }

        $grupo = !empty($raw['codigo']) ? (int) $raw['codigo'][0] : 1;
        $nivel = substr_count($raw['codigo'], '.') + 1;
        $idPadre = $raw['id_padre'] !== '' ? (int) $raw['id_padre'] : null;

        if (!$errores && $nivel > 1) {
            if ($idPadre === null) {
                $codPadre = Cuenta::codigoPadre($raw['codigo']);
                $p = $codPadre ? Cuenta::porCodigo($empId, $codPadre) : null;
                if ($p && (int) $p['acepta_movimiento'] === 0) {
                    $idPadre = (int) $p['id_cuenta'];
                } else {
                    $errores['id_padre'] = 'Seleccione una cuenta padre agrupadora.';
                }
            } else {
                $p = Cuenta::find($idPadre, $empId);
                if (!$p || (int) $p['acepta_movimiento'] !== 0) {
                    $errores['id_padre'] = 'La cuenta padre seleccionada no es válida.';
                } elseif (!str_starts_with($raw['codigo'], $p['codigo'] . '.')) {
                    $errores['codigo'] = "El código debe iniciar con {$p['codigo']}.";
                }
            }
        }
        if ($id !== null && $idPadre === $id) {
            $errores['id_padre'] = 'Una cuenta no puede ser padre de sí misma.';
        }

        return [[
            'id_padre'          => $nivel === 1 ? null : $idPadre,
            'codigo'            => $raw['codigo'],
            'nombre'            => $raw['nombre'],
            'nivel'             => $nivel,
            'grupo'             => $grupo,
            'naturaleza'        => $raw['naturaleza'],
            'rubro'             => $raw['rubro'] !== '' && array_key_exists($raw['rubro'], Cuenta::RUBROS) ? $raw['rubro'] : null,
            'acepta_movimiento' => (int) $raw['acepta_movimiento'],
        ], $errores];
    }
}
