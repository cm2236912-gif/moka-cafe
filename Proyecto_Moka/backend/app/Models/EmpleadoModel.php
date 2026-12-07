<?php

namespace App\Models;

use CodeIgniter\Model;

class EmpleadoModel extends Model
{
    protected $table            = 'empleados';
    protected $primaryKey       = 'id_empleado';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'usuario_id',
        'puesto',
        'telefono',
        'fecha_ingreso',
    ];

    public function buscarPorUsuarioId(int $usuarioId): ?array
    {
        return $this->where('usuario_id', $usuarioId)->first();
    }
}
