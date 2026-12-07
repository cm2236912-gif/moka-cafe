<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductoIngredienteModel extends Model
{
    protected $table            = 'producto_ingrediente';
    protected $primaryKey       = 'id_producto_ingrediente';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'producto_id',
        'ingrediente_id',
        'cantidad',
    ];

    public function obtenerRecetaPorProducto(int $productoId): array
    {
        return $this->db->table('producto_ingrediente pi')
            ->select('pi.*, i.nombre AS ingrediente_nombre, i.unidad_medida, i.stock_actual')
            ->join('ingredientes i', 'i.id_ingrediente = pi.ingrediente_id', 'inner')
            ->where('pi.producto_id', $productoId)
            ->get()
            ->getResultArray();
    }

    public function actualizarRecetaProducto(int $productoId, array $insumos): void
    {
        $this->where('producto_id', $productoId)->delete();
        foreach ($insumos as $insumo) {
            $ingId = (int) ($insumo['ingrediente_id'] ?? 0);
            $cant  = (float) ($insumo['cantidad'] ?? 0);
            if ($ingId > 0 && $cant > 0) {
                $this->insert([
                    'producto_id'    => $productoId,
                    'ingrediente_id' => $ingId,
                    'cantidad'       => $cant,
                ]);
            }
        }
    }
}
