<?php

namespace App\Models;

use CodeIgniter\Model;

class ReporteModel extends Model
{
    protected $table      = 'pedidos';
    protected $primaryKey = 'id_pedido';
    protected $returnType = 'array';

    /**
     * Resumen general en tiempo real para el Dashboard (Sección 7.2).
     */
    public function obtenerResumenDashboard(): array
    {
        // RN-19: Solo sumar pedidos pagados y no cancelados
        $rowVentas = $this->db->table('pagos pg')
            ->select('COALESCE(SUM(pg.monto), 0) AS total_ventas, COUNT(pg.id_pago) AS total_pagos')
            ->join('pedidos p', 'p.id_pedido = pg.pedido_id', 'inner')
            ->where('p.estado_id !=', 5)
            ->where('pg.estado', 'pagado')
            ->get()
            ->getRowArray();

        $totalPedidos     = $this->db->table('pedidos')->countAllResults();
        $pedidosPendientes = $this->db->table('pedidos')->whereIn('estado_id', [1, 2, 3])->countAllResults();
        $productosActivos = $this->db->table('productos')->where('estado', 'activo')->countAllResults();
        $clientesActivos  = $this->db->table('clientes')->where('estado', 'activo')->countAllResults();
        $mesasDisponibles = $this->db->table('mesas')->where('estado', 'disponible')->countAllResults();
        $mesasOcupadas    = $this->db->table('mesas')->where('estado', 'ocupada')->countAllResults();
        $mesasReservadas  = $this->db->table('mesas')->where('estado', 'reservada')->countAllResults();

        $ingredienteModel = new IngredienteModel();
        $stockBajo = $ingredienteModel->listarAlertasStockBajo();

        return [
            'total_ventas'       => round((float) ($rowVentas['total_ventas'] ?? 0), 2),
            'total_pagos'        => (int) ($rowVentas['total_pagos'] ?? 0),
            'total_pedidos'      => $totalPedidos,
            'pedidos_pendientes' => $pedidosPendientes,
            'productos_activos'  => $productosActivos,
            'clientes_activos'   => $clientesActivos,
            'mesas_disponibles'  => $mesasDisponibles,
            'mesas_ocupadas'     => $mesasOcupadas,
            'mesas_reservadas'   => $mesasReservadas,
            'alertas_stock_bajo' => count($stockBajo),
            'ingredientes_bajos' => $stockBajo,
            'ventas_por_dia'     => $this->ventasPorDia(),
            'top_productos'      => $this->productosMasVendidos(),
        ];
    }

    /**
     * Consulta ventas agrupadas por fecha en un rango.
     */
    public function ventasPorFecha(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $builder = $this->db->table('pedidos p')
            ->select('p.id_pedido, p.fecha_pedido, p.subtotal, p.descuento, p.total, COALESCE(c.nombre, "Cliente de Mostrador") AS cliente_nombre, u.nombre AS empleado_nombre, m.numero_mesa, ep.nombre_estado, pg.metodo_pago, pg.fecha_pago, pg.monto AS monto_pagado')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'inner')
            ->join('clientes c', 'c.id_cliente = p.cliente_id', 'left')
            ->join('empleados e', 'e.id_empleado = p.empleado_id', 'inner')
            ->join('usuarios u', 'u.id_usuario = e.usuario_id', 'inner')
            ->join('mesas m', 'm.id_mesa = p.mesa_id', 'inner')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->where('p.estado_id !=', 5)
            ->where('pg.estado', 'pagado')
            ->orderBy('p.fecha_pedido', 'DESC');

        if (! empty($fechaInicio)) {
            $builder->where('DATE(p.fecha_pedido) >=', $fechaInicio);
        }
        if (! empty($fechaFin)) {
            $builder->where('DATE(p.fecha_pedido) <=', $fechaFin);
        }

        $detalle = $builder->get()->getResultArray();
        $totalVentas = 0.0;
        foreach ($detalle as &$fila) {
            $fila['subtotal']     = round((float) $fila['subtotal'], 2);
            $fila['descuento']    = round((float) $fila['descuento'], 2);
            $fila['total']        = round((float) $fila['total'], 2);
            $fila['monto_pagado'] = round((float) $fila['monto_pagado'], 2);
            $totalVentas          = round($totalVentas + $fila['monto_pagado'], 2);
        }

        return [
            'total_ventas' => $totalVentas,
            'num_pedidos'  => count($detalle),
            'detalle'      => $detalle,
        ];
    }

    /**
     * Gráfica de ventas agrupadas por día (SUM y GROUP BY).
     */
    public function ventasPorDia(?string $fechaInicio = null, ?string $fechaFin = null): array
    {
        $builder = $this->db->table('pedidos p')
            ->select('DATE(p.fecha_pedido) AS fecha, COUNT(p.id_pedido) AS num_pedidos, ROUND(SUM(pg.monto), 2) AS total_dia')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'inner')
            ->where('p.estado_id !=', 5)
            ->where('pg.estado', 'pagado')
            ->groupBy('DATE(p.fecha_pedido)')
            ->orderBy('DATE(p.fecha_pedido)', 'ASC');

        if (! empty($fechaInicio)) {
            $builder->where('DATE(p.fecha_pedido) >=', $fechaInicio);
        }
        if (! empty($fechaFin)) {
            $builder->where('DATE(p.fecha_pedido) <=', $fechaFin);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Productos más vendidos con INNER JOIN entre pedidos, detalle_pedido, productos y pagos.
     */
    public function productosMasVendidos(?string $fechaInicio = null, ?string $fechaFin = null, int $limite = 8): array
    {
        $builder = $this->db->table('detalle_pedido dp')
            ->select('pr.id_producto, pr.nombre, c.nombre AS categoria, SUM(dp.cantidad) AS total_unidades, ROUND(SUM(dp.subtotal), 2) AS total_ingresos')
            ->join('pedidos p', 'p.id_pedido = dp.pedido_id', 'inner')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'inner')
            ->join('productos pr', 'pr.id_producto = dp.producto_id', 'inner')
            ->join('categorias c', 'c.id_categoria = pr.categoria_id', 'inner')
            ->where('p.estado_id !=', 5)
            ->groupBy('pr.id_producto')
            ->orderBy('total_unidades', 'DESC')
            ->limit($limite);

        if (! empty($fechaInicio)) {
            $builder->where('DATE(p.fecha_pedido) >=', $fechaInicio);
        }
        if (! empty($fechaFin)) {
            $builder->where('DATE(p.fecha_pedido) <=', $fechaFin);
        }

        return $builder->get()->getResultArray();
    }
}
