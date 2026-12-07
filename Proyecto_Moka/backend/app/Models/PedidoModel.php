<?php

namespace App\Models;

use CodeIgniter\Model;

class PedidoModel extends Model
{
    protected $table            = 'pedidos';
    protected $primaryKey       = 'id_pedido';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'cliente_id',
        'empleado_id',
        'mesa_id',
        'fecha_pedido',
        'estado_id',
        'subtotal',
        'descuento',
        'total',
    ];

    /**
     * Lista los pedidos con cliente, empleado, mesa, estado, estado de pago y sus renglones de detalle.
     */
    public function listarPedidosCompletos(bool $soloPendientes = false): array
    {
        $builder = $this->db->table('pedidos p')
            ->select('p.*, COALESCE(c.nombre, "Cliente de Mostrador") AS cliente_nombre, u.nombre AS empleado_nombre, m.numero_mesa, ep.nombre_estado, pg.id_pago, pg.metodo_pago, pg.estado AS estado_pago')
            ->join('clientes c', 'c.id_cliente = p.cliente_id', 'left')
            ->join('empleados e', 'e.id_empleado = p.empleado_id', 'inner')
            ->join('usuarios u', 'u.id_usuario = e.usuario_id', 'inner')
            ->join('mesas m', 'm.id_mesa = p.mesa_id', 'inner')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'left')
            ->orderBy('p.id_pedido', 'DESC');

        if ($soloPendientes) {
            // Estados 1 (Pendiente), 2 (En preparación), 3 (Listo)
            $builder->whereIn('p.estado_id', [1, 2, 3]);
        }

        $pedidos = $builder->get()->getResultArray();
        if (empty($pedidos)) {
            return [];
        }

        $ids = array_map(static fn($r) => (int) $r['id_pedido'], $pedidos);
        $detalles = $this->db->table('detalle_pedido dp')
            ->select('dp.*, pr.nombre AS producto_nombre, pr.imagen')
            ->join('productos pr', 'pr.id_producto = dp.producto_id', 'inner')
            ->whereIn('dp.pedido_id', $ids)
            ->get()
            ->getResultArray();

        $detallesPorPedido = [];
        foreach ($detalles as $d) {
            $detallesPorPedido[(int) $d['pedido_id']][] = $d;
        }

        foreach ($pedidos as &$ped) {
            $idPed = (int) $ped['id_pedido'];
            $ped['subtotal']  = round((float) $ped['subtotal'], 2);
            $ped['descuento'] = round((float) $ped['descuento'], 2);
            $ped['total']     = round((float) $ped['total'], 2);
            $ped['pagado']    = ! empty($ped['id_pago']);
            $ped['detalles']  = $detallesPorPedido[$idPed] ?? [];
        }

        return $pedidos;
    }

    /**
     * Crea un pedido recalculando precios y promociones en el servidor (RN-11, RN-13..RN-16, RN-21, RN-24, RN-25).
     */
    public function crearPedidoTransaccional(?int $clienteId, int $empleadoId, int $mesaId, array $items, float $descuentoManual = 0.0): array
    {
        if (empty($items)) {
            return ['success' => false, 'message' => 'El pedido debe contener al menos un producto.'];
        }

        // Verificar mesa y validar que no esté ocupada
        $mesa = $this->db->table('mesas')->where('id_mesa', $mesaId)->get()->getRowArray();
        if (! $mesa) {
            return ['success' => false, 'message' => 'La mesa seleccionada no existe.'];
        }
        if ($mesa['estado'] === 'ocupada') {
            return [
                'success' => false,
                'message' => "La Mesa #{$mesa['numero_mesa']} ya se encuentra ocupada y no puede volver a ocuparse hasta que se cobre o cancele su pedido actual.",
            ];
        }

        $productoModel = new ProductoModel();
        $catalogoActivo = $productoModel->listarProductosCompletos(null, '', true);
        $mapaProductos = [];
        foreach ($catalogoActivo as $p) {
            $mapaProductos[(int) $p['id_producto']] = $p;
        }

        $renglones = [];
        $subtotalPedido = 0.0;
        $descuentoPromociones = 0.0;

        foreach ($items as $item) {
            $prodId = (int) ($item['producto_id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($prodId <= 0 || $cantidad <= 0) {
                return ['success' => false, 'message' => 'Cada producto debe tener una cantidad entera mayor a 0.'];
            }

            if (! isset($mapaProductos[$prodId])) {
                return ['success' => false, 'message' => "El producto #{$prodId} no existe o no se encuentra activo."];
            }

            $prod = $mapaProductos[$prodId];
            $precioUnitario = (float) $prod['precio']; // RN-15: Precio congelado desde MySQL
            $subtotalRenglon = round($cantidad * $precioUnitario, 2); // RN-16
            $descuentoRenglon = round($cantidad * (float) ($prod['descuento_unitario'] ?? 0), 2);

            $subtotalPedido = round($subtotalPedido + $subtotalRenglon, 2);
            $descuentoPromociones = round($descuentoPromociones + $descuentoRenglon, 2);

            $renglones[] = [
                'producto_id'     => $prodId,
                'cantidad'        => $cantidad,
                'precio_unitario' => $precioUnitario,
                'subtotal'        => $subtotalRenglon,
            ];
        }

        $descuentoTotal = max($descuentoPromociones, round($descuentoManual, 2));
        if ($descuentoTotal < 0 || $descuentoTotal > $subtotalPedido) {
            return ['success' => false, 'message' => 'El descuento no puede ser negativo ni mayor al subtotal del pedido.'];
        }

        $totalPedido = round($subtotalPedido - $descuentoTotal, 2);

        $this->db->transStart();

        $this->insert([
            'cliente_id'  => ($clienteId && $clienteId > 0) ? $clienteId : 1,
            'empleado_id' => $empleadoId,
            'mesa_id'     => $mesaId,
            'estado_id'   => 1, // 1 = Pendiente
            'subtotal'    => $subtotalPedido,
            'descuento'   => $descuentoTotal,
            'total'       => $totalPedido,
        ]);

        $pedidoId = (int) $this->getInsertID();

        foreach ($renglones as $r) {
            $r['pedido_id'] = $pedidoId;
            $this->db->table('detalle_pedido')->insert($r);
        }

        // RN-21: Al abrir un pedido en local la mesa pasa a ocupada
        $this->db->table('mesas')->where('id_mesa', $mesaId)->update(['estado' => 'ocupada']);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'No fue posible guardar el pedido en la base de datos.'];
        }

        return [
            'success' => true,
            'message' => 'Pedido registrado correctamente.',
            'data'    => [
                'id_pedido' => $pedidoId,
                'subtotal'  => $subtotalPedido,
                'descuento' => $descuentoTotal,
                'total'     => $totalPedido,
                'estado'    => 'Pendiente',
                'estado_id' => 1,
            ],
        ];
    }

    /**
     * Cambia el estado de un pedido respetando RN-17, RN-19, RN-21, RN-26 y RN-29 (descuento automático de insumos).
     */
    public function cambiarEstadoTransaccional(int $pedidoId, int $nuevoEstadoId, int $usuarioId): array
    {
        $pedido = $this->db->table('pedidos p')
            ->select('p.*, ep.nombre_estado, pg.id_pago')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'left')
            ->where('p.id_pedido', $pedidoId)
            ->get()
            ->getRowArray();

        if (! $pedido) {
            return ['success' => false, 'message' => 'El pedido especificado no existe.'];
        }

        $estadoActual = (int) $pedido['estado_id'];
        $yaPagado = ! empty($pedido['id_pago']);

        // RN-19: Un pedido ya pagado no puede cancelarse
        if ($nuevoEstadoId === 5 && $yaPagado) {
            return ['success' => false, 'message' => 'No se puede cancelar un pedido que ya fue pagado.'];
        }

        // RN-17: Orden estricto: 1 (Pendiente) -> 2 (En preparación) -> 3 (Listo) -> 4 (Entregado)
        // Cancelado (5) solo desde 1 o 2.
        $transicionesPermitidas = [
            1 => [2, 5],
            2 => [3, 5],
            3 => [4],
            4 => [],
            5 => [],
        ];

        if (! in_array($nuevoEstadoId, $transicionesPermitidas[$estadoActual] ?? [], true)) {
            return [
                'success' => false,
                'message' => 'Transición de estado no permitida según la regla RN-17 (Pendiente → En preparación → Listo → Entregado).',
            ];
        }

        // RN-29: Al pasar a En preparación (2), descontar insumos según producto_ingrediente
        $insumosRequeridos = [];
        if ($nuevoEstadoId === 2) {
            $detalles = $this->db->table('detalle_pedido')
                ->where('pedido_id', $pedidoId)
                ->get()
                ->getResultArray();

            foreach ($detalles as $det) {
                $receta = $this->db->table('producto_ingrediente pi')
                    ->select('pi.*, i.nombre AS ingrediente_nombre, i.stock_actual, i.unidad_medida')
                    ->join('ingredientes i', 'i.id_ingrediente = pi.ingrediente_id', 'inner')
                    ->where('pi.producto_id', (int) $det['producto_id'])
                    ->get()
                    ->getResultArray();

                foreach ($receta as $ins) {
                    $ingId = (int) $ins['ingrediente_id'];
                    $cantNecesaria = (float) $ins['cantidad'] * (int) $det['cantidad'];
                    if (! isset($insumosRequeridos[$ingId])) {
                        $insumosRequeridos[$ingId] = [
                            'ingrediente_id' => $ingId,
                            'nombre'         => $ins['ingrediente_nombre'],
                            'stock_actual'   => (float) $ins['stock_actual'],
                            'unidad_medida'  => $ins['unidad_medida'],
                            'cantidad_total' => 0.0,
                        ];
                    }
                    $insumosRequeridos[$ingId]['cantidad_total'] += $cantNecesaria;
                }
            }

            // RN-26: Verificar que ningún ingrediente quede con stock negativo
            foreach ($insumosRequeridos as $req) {
                if ($req['cantidad_total'] > $req['stock_actual']) {
                    return [
                        'success' => false,
                        'message' => "Stock insuficiente de {$req['nombre']}. Se requieren {$req['cantidad_total']} {$req['unidad_medida']} y solo hay {$req['stock_actual']}.",
                    ];
                }
            }
        }

        $this->db->transStart();

        $this->update($pedidoId, ['estado_id' => $nuevoEstadoId]);

        if ($nuevoEstadoId === 2 && ! empty($insumosRequeridos)) {
            foreach ($insumosRequeridos as $req) {
                $nuevoStock = round($req['stock_actual'] - $req['cantidad_total'], 2);
                $this->db->table('ingredientes')
                    ->where('id_ingrediente', $req['ingrediente_id'])
                    ->update(['stock_actual' => $nuevoStock]);

                $this->db->table('movimientos_inventario')->insert([
                    'ingrediente_id'  => $req['ingrediente_id'],
                    'tipo_movimiento' => 'salida',
                    'cantidad'        => $req['cantidad_total'],
                    'motivo'          => "Descuento automático por preparación del Pedido #{$pedidoId}",
                    'usuario_id'      => $usuarioId,
                ]);
            }
        }

        // RN-21: Si el pedido pasa a Cancelado (5), liberar la mesa a disponible
        if ($nuevoEstadoId === 5) {
            $this->db->table('mesas')
                ->where('id_mesa', (int) $pedido['mesa_id'])
                ->update(['estado' => 'disponible']);
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Error al actualizar el estado del pedido.'];
        }

        $estadoRow = $this->db->table('estados_pedido')->where('id_estado', $nuevoEstadoId)->get()->getRowArray();

        return [
            'success' => true,
            'message' => $nuevoEstadoId === 2
                ? 'Pedido en preparación e insumos descontados automáticamente del inventario.'
                : 'Estado del pedido actualizado a ' . ($estadoRow['nombre_estado'] ?? ''),
            'data'    => [
                'id_pedido' => $pedidoId,
                'estado_id' => $nuevoEstadoId,
                'estado'    => $estadoRow['nombre_estado'] ?? '',
            ],
        ];
    }
}
