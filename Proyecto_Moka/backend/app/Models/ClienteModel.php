<?php

namespace App\Models;

use CodeIgniter\Model;

class ClienteModel extends Model
{
    protected $table            = 'clientes';
    protected $primaryKey       = 'id_cliente';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nombre',
        'telefono',
        'correo',
        'estado',
        'fecha_registro',
    ];

    /**
     * Lista los clientes junto con el conteo de sus pedidos y total consumido.
     */
    public function listarConResumen(string $busqueda = ''): array
    {
        $builder = $this->db->table('clientes c')
            ->select('c.*, COUNT(DISTINCT p.id_pedido) AS total_pedidos, COALESCE(SUM(p.total), 0) AS monto_acumulado')
            ->join('pedidos p', 'p.cliente_id = c.id_cliente', 'left')
            ->groupBy('c.id_cliente')
            ->orderBy('c.id_cliente', 'ASC');

        if ($busqueda !== '') {
            $builder->groupStart()
                ->like('c.nombre', $busqueda)
                ->orLike('c.correo', $busqueda)
                ->orLike('c.telefono', $busqueda)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Obtiene el historial de pedidos y reservaciones de un cliente.
     */
    public function obtenerHistorial(int $clienteId): array
    {
        $pedidos = $this->db->table('pedidos p')
            ->select('p.id_pedido, p.fecha_pedido, p.subtotal, p.descuento, p.total, ep.nombre_estado, m.numero_mesa, pg.metodo_pago, pg.estado AS estado_pago')
            ->join('estados_pedido ep', 'ep.id_estado = p.estado_id', 'inner')
            ->join('mesas m', 'm.id_mesa = p.mesa_id', 'left')
            ->join('pagos pg', 'pg.pedido_id = p.id_pedido', 'left')
            ->where('p.cliente_id', $clienteId)
            ->orderBy('p.fecha_pedido', 'DESC')
            ->get()
            ->getResultArray();

        $reservaciones = $this->db->table('reservaciones r')
            ->select('r.id_reservacion, r.fecha, r.hora, r.personas, r.estado, m.numero_mesa')
            ->join('mesas m', 'm.id_mesa = r.mesa_id', 'inner')
            ->where('r.cliente_id', $clienteId)
            ->orderBy('r.fecha', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'pedidos'       => $pedidos,
            'reservaciones' => $reservaciones,
        ];
    }

    /**
     * Verifica si el cliente tiene historial en pedidos, reservaciones o reseñas.
     */
    public function tieneHistorial(int $clienteId): bool
    {
        $pedidos = $this->db->table('pedidos')->where('cliente_id', $clienteId)->countAllResults();
        $reservas = $this->db->table('reservaciones')->where('cliente_id', $clienteId)->countAllResults();
        $resenas = $this->db->table('resenas')->where('cliente_id', $clienteId)->countAllResults();

        return ($pedidos + $reservas + $resenas) > 0;
    }
}
