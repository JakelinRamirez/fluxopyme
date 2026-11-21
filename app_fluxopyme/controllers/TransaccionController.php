<?php
declare(strict_types=1);

final class TransaccionController extends Controller
{
    public function index(): void
    {
        $this->authorize('transacciones.ver');
        $empId = $this->empresaId();
        $filtros = [
            'tipo'         => (string) $this->query('tipo', ''),
            'id_categoria' => $this->queryInt('id_categoria', 0) ?: '',
            'desde'        => (string) $this->query('desde', ''),
            'hasta'        => (string) $this->query('hasta', ''),
            'metodo_pago'  => (string) $this->query('metodo_pago', ''),
            'estado'       => $this->query('estado', '1'),
            'q'            => (string) $this->query('q', ''),
        ];
        $page = max(1, $this->queryInt('page', 1));
        $total = Transaccion::contar($empId, $filtros);
        $pag = new Paginator($total, $page, POR_PAGINA);

        $this->view('transacciones/index', [
            'titulo'        => 'Ingresos y gastos',
            'subtitulo'     => 'Registro, consulta y control de movimientos financieros',
            'items'         => Transaccion::listar($empId, $filtros, $pag->limit, $pag->offset),
            'resumen'       => Transaccion::resumenFinanciero($empId, $filtros),
            'categorias'    => Categoria::listar($empId),
            'filtros'       => $filtros,
            'pag'           => $pag,
        ]);
    }

    public function crear(): void
    {
        $this->authorize('transacciones.crear');
        $empId = $this->empresaId();
        $this->view('transacciones/form', [
            'titulo'     => 'Nuevo movimiento',
            'subtitulo'  => 'Registrar ingreso o gasto en un período fiscal abierto',
            'item'       => ['tipo' => $this->query('tipo', 'INGRESO'), 'fecha' => date('Y-m-d'), 'tipo_comprobante' => 'FACTURA', 'metodo_pago' => 'EFECTIVO'],
            'categorias' => Categoria::listar($empId, null, true),
            'esNuevo'    => true,
        ]);
    }

    public function guardar(): void
    {
        $this->authorize('transacciones.crear');
        $this->requirePost();
        $empId = $this->empresaId();

        [$data, $errores] = $this->validar($empId);
        if ($errores) {
            $this->backWithErrors($errores, 'transaccion/crear');
        }

        $data['id_empresa'] = $empId;
        $data['id_usuario'] = Auth::id();
        $id = Transaccion::crear($data);
        Auditoria::registrar('Transacciones', 'CREAR', "Movimiento #$id ({$data['tipo']}) por " . money($data['monto']));
        flash('success', 'Movimiento registrado correctamente.');
        $this->redirect('transaccion/index');
    }

    public function editar(): void
    {
        $this->authorize('transacciones.editar');
        $empId = $this->empresaId();
        $item = $this->orFail(Transaccion::find($this->queryInt('id'), $empId));
        if ((int) $item['estado'] !== 1 || $item['periodo_estado'] !== 'ABIERTO') {
            flash('warning', 'Solo se pueden editar movimientos activos pertenecientes a un período abierto.');
            $this->redirect('transaccion/index');
        }
        $this->view('transacciones/form', [
            'titulo'     => 'Editar movimiento #' . $item['id_transaccion'],
            'item'       => $item,
            'categorias' => Categoria::listar($empId, null, true),
            'esNuevo'    => false,
        ]);
    }

    public function actualizar(): void
    {
        $this->authorize('transacciones.editar');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $actual = $this->orFail(Transaccion::find($id, $empId));
        if ((int) $actual['estado'] !== 1 || $actual['periodo_estado'] !== 'ABIERTO') {
            flash('danger', 'No es posible modificar un movimiento anulado o de un período cerrado.');
            $this->redirect('transaccion/index');
        }

        [$data, $errores] = $this->validar($empId);
        if ($errores) {
            $this->backWithErrors($errores, 'transaccion/editar', ['id' => $id]);
        }

        Transaccion::actualizar($id, $empId, $data);
        Auditoria::registrar('Transacciones', 'EDITAR', "Movimiento #$id actualizado a " . money($data['monto']));
        flash('success', 'Movimiento actualizado.');
        $this->redirect('transaccion/index');
    }

    public function anular(): void
    {
        $this->authorize('transacciones.anular');
        $this->requirePost();
        $empId = $this->empresaId();
        $id = $this->inputInt('id');
        $item = $this->orFail(Transaccion::find($id, $empId));
        if ($item['periodo_estado'] !== 'ABIERTO') {
            flash('danger', 'No se pueden anular movimientos de un período cerrado.');
            $this->redirect('transaccion/index');
        }
        $motivo = (string) $this->input('motivo', 'Anulado por usuario autorizado');
        Transaccion::anular($id, $empId, mb_substr($motivo, 0, 255));
        Auditoria::registrar('Transacciones', 'ANULAR', "Movimiento #$id anulado. Motivo: $motivo");
        flash('warning', "Movimiento #$id anulado.");
        $this->redirect('transaccion/index');
    }

    private function validar(int $empId): array
    {
        $raw = [
            'tipo'               => (string) $this->input('tipo', ''),
            'id_categoria'       => (string) $this->input('id_categoria', ''),
            'monto'              => (string) $this->input('monto', ''),
            'fecha'              => (string) $this->input('fecha', ''),
            'tipo_comprobante'   => (string) $this->input('tipo_comprobante', 'FACTURA'),
            'numero_comprobante' => (string) $this->input('numero_comprobante', ''),
            'metodo_pago'        => (string) $this->input('metodo_pago', 'EFECTIVO'),
            'concepto'           => (string) $this->input('concepto', ''),
            'observaciones'      => (string) $this->input('observaciones', ''),
        ];
        $errores = Validator::make($raw, [
            'tipo'               => 'required|in:INGRESO,GASTO',
            'id_categoria'       => 'required|int|gt:0',
            'monto'              => 'required|decimal|gt:0',
            'fecha'              => 'required|date',
            'tipo_comprobante'   => 'required|in:CCF,FACTURA,RECIBO,TICKET,OTRO',
            'numero_comprobante' => 'max:40',
            'metodo_pago'        => 'required|in:EFECTIVO,TRANSFERENCIA,TARJETA,CHEQUE',
            'concepto'           => 'required|max:200',
            'observaciones'      => 'max:1000',
        ], ['id_categoria' => 'La categoría', 'monto' => 'El monto', 'fecha' => 'La fecha', 'concepto' => 'El concepto']);

        $idPeriodo = 0;
        if (!isset($errores['fecha'])) {
            $periodo = Periodo::abiertoParaFecha($empId, $raw['fecha']);
            if (!$periodo) {
                $errores['fecha'] = 'La fecha no corresponde a un período fiscal abierto para esta empresa.';
            } else {
                $idPeriodo = (int) $periodo['id_periodo'];
            }
        }
        if (!isset($errores['id_categoria']) && !isset($errores['tipo'])) {
            $cat = Categoria::find((int) $raw['id_categoria'], $empId);
            if (!$cat || (int) $cat['estado'] !== 1) {
                $errores['id_categoria'] = 'La categoría seleccionada no es válida o está inactiva.';
            } elseif ($cat['tipo'] !== $raw['tipo']) {
                $errores['id_categoria'] = 'La categoría no corresponde al tipo de movimiento seleccionado.';
            }
        }

        return [[
            'id_periodo'         => $idPeriodo,
            'id_categoria'       => (int) $raw['id_categoria'],
            'tipo'               => $raw['tipo'],
            'monto'              => round((float) $raw['monto'], 2),
            'fecha'              => $raw['fecha'],
            'tipo_comprobante'   => $raw['tipo_comprobante'],
            'numero_comprobante' => $raw['numero_comprobante'] ?: null,
            'metodo_pago'        => $raw['metodo_pago'],
            'concepto'           => $raw['concepto'],
            'observaciones'      => $raw['observaciones'] ?: null,
        ], $errores];
    }
}
