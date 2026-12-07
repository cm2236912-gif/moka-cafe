<?php

namespace App\Models;

use CodeIgniter\Model;

class IngredienteModel extends Model
{
    protected $table            = 'ingredientes';
    protected $primaryKey       = 'id_ingrediente';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nombre',
        'unidad_medida',
        'stock_actual',
        'stock_minimo',
        'estado',
    ];

    /**
     * Lista todos los ingredientes indicando si están por reponer (RN-27: stock_actual <= stock_minimo).
     */
    public function listarConEstadoReposicion(): array
    {
        $items = $this->orderBy('id_ingrediente', 'ASC')->findAll();
        foreach ($items as &$item) {
            $item['stock_actual'] = (float) $item['stock_actual'];
            $item['stock_minimo'] = (float) $item['stock_minimo'];
            $item['por_reponer']  = $item['stock_actual'] <= $item['stock_minimo'];
        }
        return $items;
    }

    /**
     * Devuelve únicamente los ingredientes activos con alerta de stock bajo.
     */
    public function listarAlertasStockBajo(): array
    {
        return $this->where('estado', 'activo')
            ->where('stock_actual <= stock_minimo', null, false)
            ->orderBy('stock_actual', 'ASC')
            ->findAll();
    }
}
