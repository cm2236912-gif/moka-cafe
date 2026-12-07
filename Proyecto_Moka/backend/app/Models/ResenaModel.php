<?php

namespace App\Models;

use CodeIgniter\Model;

class ResenaModel extends Model
{
    protected $table            = 'resenas';
    protected $primaryKey       = 'id_resena';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'cliente_id',
        'producto_id',
        'calificacion',
        'comentario',
        'fecha',
    ];

    public function listarResenasCompletas(?int $productoId = null): array
    {
        $builder = $this->db->table('resenas r')
            ->select('r.*, c.nombre AS cliente_nombre, p.nombre AS producto_nombre')
            ->join('clientes c', 'c.id_cliente = r.cliente_id', 'inner')
            ->join('productos p', 'p.id_producto = r.producto_id', 'inner')
            ->orderBy('r.fecha', 'DESC');

        if ($productoId !== null && $productoId > 0) {
            $builder->where('r.producto_id', $productoId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Verifica la regla RN-30: un cliente solo puede reseñar una vez el mismo producto.
     */
    public function yaExisteResena(int $clienteId, int $productoId): bool
    {
        return $this->where('cliente_id', $clienteId)
            ->where('producto_id', $productoId)
            ->countAllResults() > 0;
    }

    public function obtenerPromedioProducto(int $productoId): float
    {
        $row = $this->selectAvg('calificacion', 'promedio')
            ->where('producto_id', $productoId)
            ->first();

        return round((float) ($row['promedio'] ?? 0), 1);
    }
}
