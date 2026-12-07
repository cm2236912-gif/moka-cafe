<?php

namespace App\Models;

use CodeIgniter\Model;

class PagoModel extends Model
{
    protected $table            = 'pagos';
    protected $primaryKey       = 'id_pago';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'pedido_id',
        'metodo_pago',
        'monto',
        'fecha_pago',
        'estado',
    ];

    /**
     * Lista todos los pagos con el detalle completo de productos, cliente, mesa y mesero que atendió.
     */
    public function listarPagosCompletos(): array
    {
        $pagos = $this->db->table('pagos pg')
            ->select('pg.*, p.subtotal, p.descuento, p.total, p.fecha_pedido, COALESCE(c.nombre, "Cliente de Mostrador") AS cliente_nombre, u.nombre AS empleado_nombre, m.numero_mesa, ep.nombre_estado AS estado_pedido')
            ->join('pedidos p', 'p.id_pedido = pg.pedido_id', 'inner')
            ->join('clientes c', 'c.id_cliente = p.cliente_id', 'left')
            ->join('empleados e', 'e.id_empleado = p.empleado_id', 'inner')
            ->join('usuarios u', 'u.id_usuario = e.usuario_id', 'inner')
            ->join('mesas m', 'm.id_mesa = p.mesa_id', 'inner')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->orderBy('pg.fecha_pago', 'DESC')
            ->orderBy('pg.id_pago', 'DESC')
            ->get()
            ->getResultArray();

        if (empty($pagos)) {
            return [];
        }

        $pedidosIds = array_map(static fn($r) => (int) $r['pedido_id'], $pagos);
        $detalles = $this->db->table('detalle_pedido dp')
            ->select('dp.*, pr.nombre AS producto_nombre')
            ->join('productos pr', 'pr.id_producto = dp.producto_id', 'inner')
            ->whereIn('dp.pedido_id', $pedidosIds)
            ->get()
            ->getResultArray();

        $detallesPorPedido = [];
        foreach ($detalles as $d) {
            $detallesPorPedido[(int) $d['pedido_id']][] = [
                'producto_nombre' => $d['producto_nombre'],
                'cantidad'        => (int) $d['cantidad'],
                'precio_unitario' => round((float) $d['precio_unitario'], 2),
                'subtotal'        => round((float) $d['subtotal'], 2),
            ];
        }

        foreach ($pagos as &$pg) {
            $pg['subtotal']  = round((float) $pg['subtotal'], 2);
            $pg['descuento'] = round((float) $pg['descuento'], 2);
            $pg['total']     = round((float) $pg['total'], 2);
            $pg['monto']     = round((float) $pg['monto'], 2);
            $pg['detalles']  = $detallesPorPedido[(int) $pg['pedido_id']] ?? [];
        }

        return $pagos;
    }

    /**
     * Obtiene un único pago completo con los productos del pedido para imprimir o generar comprobante PDF.
     */
    public function obtenerComprobantePorId(int $idPago): ?array
    {
        $pago = $this->db->table('pagos pg')
            ->select('pg.*, p.subtotal, p.descuento, p.total, p.fecha_pedido, COALESCE(c.nombre, "Cliente de Mostrador") AS cliente_nombre, u.nombre AS empleado_nombre, m.numero_mesa, ep.nombre_estado AS estado_pedido')
            ->join('pedidos p', 'p.id_pedido = pg.pedido_id', 'inner')
            ->join('clientes c', 'c.id_cliente = p.cliente_id', 'left')
            ->join('empleados e', 'e.id_empleado = p.empleado_id', 'inner')
            ->join('usuarios u', 'u.id_usuario = e.usuario_id', 'inner')
            ->join('mesas m', 'm.id_mesa = p.mesa_id', 'inner')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->where('pg.id_pago', $idPago)
            ->get()
            ->getRowArray();

        if (! $pago) {
            return null;
        }

        $detalles = $this->db->table('detalle_pedido dp')
            ->select('dp.*, pr.nombre AS producto_nombre')
            ->join('productos pr', 'pr.id_producto = dp.producto_id', 'inner')
            ->where('dp.pedido_id', (int) $pago['pedido_id'])
            ->get()
            ->getResultArray();

        $pago['subtotal']  = round((float) $pago['subtotal'], 2);
        $pago['descuento'] = round((float) $pago['descuento'], 2);
        $pago['total']     = round((float) $pago['total'], 2);
        $pago['monto']     = round((float) $pago['monto'], 2);
        $pago['detalles']  = array_map(static fn($d) => [
            'producto_nombre' => $d['producto_nombre'],
            'cantidad'        => (int) $d['cantidad'],
            'precio_unitario' => round((float) $d['precio_unitario'], 2),
            'subtotal'        => round((float) $d['subtotal'], 2),
        ], $detalles);

        return $pago;
    }

    /**
     * Registra el pago de un pedido validando método, monto, evitando duplicados y liberando la mesa.
     */
    public function registrarPagoTransaccional(int $pedidoId, string $metodoPago, float $montoRecibido): array
    {
        $metodosValidos = ['efectivo', 'tarjeta', 'transferencia'];
        $metodo = mb_strtolower(trim($metodoPago));

        if (! in_array($metodo, $metodosValidos, true)) {
            return ['success' => false, 'message' => 'Método de pago inválido. Solo se permite efectivo, tarjeta o transferencia.'];
        }

        $pedido = $this->db->table('pedidos')->where('id_pedido', $pedidoId)->get()->getRowArray();
        if (! $pedido) {
            return ['success' => false, 'message' => 'El pedido indicado no existe.'];
        }

        if ((int) $pedido['estado_id'] === 5) {
            return ['success' => false, 'message' => 'No se puede cobrar un pedido cancelado.'];
        }

        $pagoExistente = $this->where('pedido_id', $pedidoId)->first();
        if ($pagoExistente) {
            return ['success' => false, 'message' => 'Este pedido ya cuenta con un pago registrado.'];
        }

        $totalPedido = round((float) $pedido['total'], 2);
        if (round($montoRecibido, 2) < $totalPedido) {
            return [
                'success' => false,
                'message' => 'El monto recibido ($' . number_format($montoRecibido, 2) . ') es menor al total del pedido ($' . number_format($totalPedido, 2) . ').',
            ];
        }

        $cambio = round($montoRecibido - $totalPedido, 2);

        $this->db->transStart();

        $this->insert([
            'pedido_id'   => $pedidoId,
            'metodo_pago' => $metodo,
            'monto'       => $totalPedido,
            'estado'      => 'pagado',
        ]);

        $idPago = (int) $this->getInsertID();

        // Al pagar el pedido, la mesa regresa a estado disponible
        $this->db->table('mesas')
            ->where('id_mesa', (int) $pedido['mesa_id'])
            ->update(['estado' => 'disponible']);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Error al registrar el pago en la base de datos.'];
        }

        $comprobante = $this->obtenerComprobantePorId($idPago) ?? [
            'id_pago'     => $idPago,
            'pedido_id'   => $pedidoId,
            'metodo_pago' => $metodo,
            'monto'       => $totalPedido,
            'estado'      => 'pagado',
            'detalles'    => [],
        ];

        $comprobante['monto_recibido'] = round($montoRecibido, 2);
        $comprobante['cambio']         = $cambio;

        return [
            'success' => true,
            'message' => 'Pago registrado correctamente y mesa liberada.',
            'data'    => $comprobante,
        ];
    }
}
