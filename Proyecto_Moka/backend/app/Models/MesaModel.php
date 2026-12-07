<?php

namespace App\Models;

use CodeIgniter\Model;

class MesaModel extends Model
{
    protected $table            = 'mesas';
    protected $primaryKey       = 'id_mesa';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'numero_mesa',
        'capacidad',
        'estado',
    ];

    public function listarOrdenadas(): array
    {
        return $this->orderBy('numero_mesa', 'ASC')->findAll();
    }
}
