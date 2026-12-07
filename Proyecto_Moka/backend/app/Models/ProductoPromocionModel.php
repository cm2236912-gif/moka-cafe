<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductoPromocionModel extends Model
{
    protected $table            = 'producto_promocion';
    protected $primaryKey       = 'id_producto_promocion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'producto_id',
        'promocion_id',
    ];
}
