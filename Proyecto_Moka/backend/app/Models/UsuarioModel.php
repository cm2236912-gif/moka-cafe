<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioModel extends Model
{
    protected $table            = 'usuarios';
    protected $primaryKey       = 'id_usuario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'rol_id',
        'nombre',
        'correo',
        'contrasena',
        'estado',
        'fecha_registro',
    ];

    /**
     * Busca un usuario por correo electrónico e incluye su rol y vínculos con empleado/cliente.
     */
    public function buscarPorCorreoConRol(string $correo): ?array
    {
        $usuario = $this->select('usuarios.*, roles.nombre_rol, empleados.id_empleado, empleados.puesto, empleados.telefono AS telefono_empleado')
            ->join('roles', 'roles.id_rol = usuarios.rol_id', 'inner')
            ->join('empleados', 'empleados.usuario_id = usuarios.id_usuario', 'left')
            ->where('usuarios.correo', trim($correo))
            ->first();

        if (! $usuario) {
            return null;
        }

        // Buscar si existe un registro en la tabla clientes con el mismo correo
        $cliente = $this->db->table('clientes')
            ->where('correo', $usuario['correo'])
            ->get()
            ->getRowArray();

        $usuario['cliente_id'] = $cliente ? (int) $cliente['id_cliente'] : null;
        $usuario['empleado_id'] = ! empty($usuario['id_empleado']) ? (int) $usuario['id_empleado'] : null;

        return $usuario;
    }

    /**
     * Lista todos los usuarios con su rol y datos de empleado si aplica.
     */
    public function listarConRoles(): array
    {
        return $this->select('usuarios.id_usuario, usuarios.rol_id, usuarios.nombre, usuarios.correo, usuarios.estado, usuarios.fecha_registro, roles.nombre_rol, empleados.id_empleado, empleados.puesto, empleados.telefono')
            ->join('roles', 'roles.id_rol = usuarios.rol_id', 'inner')
            ->join('empleados', 'empleados.usuario_id = usuarios.id_usuario', 'left')
            ->orderBy('usuarios.id_usuario', 'ASC')
            ->findAll();
    }
}
