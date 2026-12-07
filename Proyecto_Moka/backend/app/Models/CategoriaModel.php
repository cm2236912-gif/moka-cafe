<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoriaModel extends Model
{
    protected $table            = 'categorias';
    protected $primaryKey       = 'id_categoria';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nombre',
        'descripcion',
        'estado',
    ];

    public function listarConConteoProductos(): array
    {
        return $this->db->table('categorias c')
            ->select('c.*, COUNT(p.id_producto) AS total_productos')
            ->join('productos p', 'p.categoria_id = c.id_categoria', 'left')
            ->groupBy('c.id_categoria')
            ->orderBy('c.id_categoria', 'ASC')
            ->get()
            ->getResultArray();
    }
}
