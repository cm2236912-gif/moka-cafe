<?php

namespace App\Controllers\Api;

use App\Models\EmpleadoModel;
use App\Models\EstadoPedidoModel;
use App\Models\PedidoModel;

class PedidoController extends ApiBaseController
{
    /**
     * Lista todos los pedidos con sus detalles, mesa, cliente, empleado y estado de pago.
     */
    public function listar()
    {
        $pedidoModel = new PedidoModel();
        return $this->respondSuccess(
            'Pedidos obtenidos correctamente.',
            $pedidoModel->listarPedidosCompletos(false)
        );
    }

    /**
     * RF-08: Consulta únicamente los pedidos en curso (Pendiente, En preparación, Listo) para el tablero de Cocina/Mesero.
     */
    public function pendientes()
    {
        $pedidoModel = new PedidoModel();
        return $this->respondSuccess(
            'Pedidos pendientes de atención obtenidos correctamente.',
            $pedidoModel->listarPedidosCompletos(true)
        );
    }

    /**
     * Devuelve el catálogo de los 5 estados del pedido.
     */
    public function estados()
    {
        $estadoModel = new EstadoPedidoModel();
        return $this->respondSuccess(
            'Catálogo de estados de pedido obtenido correctamente.',
            $estadoModel->orderBy('id_estado', 'ASC')->findAll()
        );
    }

    /**
     * RF-07: Creación de pedido con varios productos.
     * - Obtiene empleado_id de la sesión activa.
     * - Congela precios y promociones desde MySQL.
     * - Calcula subtotal, descuento y total en el servidor.
     * - Cambia la mesa a ocupada.
     */
    public function guardar()
    {
        $datos     = $this->getInputData();
        $sesion    = $this->getUsuarioSesion();
        $clienteId = isset($datos['cliente_id']) ? (int) $datos['cliente_id'] : 1;
        $mesaId    = (int) ($datos['mesa_id'] ?? 0);
        $items     = $datos['items'] ?? [];
        $descuento = (float) ($datos['descuento'] ?? 0);

        if (is_string($items)) {
            $items = json_decode($items, true) ?: [];
        }

        // RN-14: Obtener el empleado que atiende desde la sesión activa
        $empleadoId = (int) ($sesion['empleado_id'] ?? 0);
        if ($empleadoId <= 0 && $sesion) {
            $empModel = new EmpleadoModel();
            $emp = $empModel->buscarPorUsuarioId((int) $sesion['id_usuario']);
            $empleadoId = $emp ? (int) $emp['id_empleado'] : 1;
        }
        if ($empleadoId <= 0) {
            $empleadoId = 1;
        }

        if ($mesaId <= 0) {
            return $this->respondError('Selecciona una mesa para el pedido.', ['mesa_id' => 'Mesa obligatoria'], 422);
        }

        $pedidoModel = new PedidoModel();
        $resultado = $pedidoModel->crearPedidoTransaccional($clienteId, $empleadoId, $mesaId, $items, $descuento);

        if (! $resultado['success']) {
            return $this->respondError($resultado['message'], [], 422);
        }

        return $this->respondSuccess($resultado['message'], $resultado['data'], 201);
    }

    /**
     * RF-08: Avanza o cancela el estado de un pedido validando RN-17, RN-19, RN-21, RN-26 y RN-29.
     */
    public function cambiarEstado($id = null)
    {
        $idPedido      = (int) $id;
        $datos         = $this->getInputData();
        $nuevoEstadoId = (int) ($datos['estado_id'] ?? $datos['nuevo_estado'] ?? 0);
        $sesion        = $this->getUsuarioSesion();
        $usuarioId     = $sesion ? (int) $sesion['id_usuario'] : 1;

        if ($idPedido <= 0 || $nuevoEstadoId <= 0) {
            return $this->respondError('Indica el pedido y el nuevo estado.');
        }

        $pedidoModel = new PedidoModel();
        $resultado = $pedidoModel->cambiarEstadoTransaccional($idPedido, $nuevoEstadoId, $usuarioId);

        if (! $resultado['success']) {
            return $this->respondError($resultado['message'], [], 422);
        }

        return $this->respondSuccess($resultado['message'], $resultado['data']);
    }
}
