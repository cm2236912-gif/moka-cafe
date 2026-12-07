<?php

namespace App\Models;

use CodeIgniter\Model;

class EstadoPedidoModel extends Model
{
    protected $table            = 'estados_pedido';
    protected $primaryKey       = 'id_estado';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nombre_estado',
        'descripcion',
    ];
}
