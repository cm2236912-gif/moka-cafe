<?php

namespace App\Controllers\Api;

use App\Models\ClienteModel;
use App\Models\EmpleadoModel;
use App\Models\RolModel;
use App\Models\UsuarioModel;
use Config\Database;

class UsuarioController extends ApiBaseController
{
    /**
     * Lista todos los usuarios con su rol y datos de empleado vinculado.
     */
    public function listar()
    {
        $usuarioModel = new UsuarioModel();
        return $this->respondSuccess(
            'Lista de usuarios obtenida correctamente.',
            $usuarioModel->listarConRoles()
        );
    }

    /**
     * Lista los 5 roles del sistema.
     */
    public function roles()
    {
        $rolModel = new RolModel();
        return $this->respondSuccess(
            'Roles del sistema obtenidos correctamente.',
            $rolModel->orderBy('id_rol', 'ASC')->findAll()
        );
    }

    /**
     * RF-01: Registro asíncrono de usuarios por el Administrador.
     * Valida RN-01 (hash y complejidad), RN-02 (correo único), RN-03 (rol válido) y RN-05 (vínculo 1:1 con empleado).
     */
    public function guardar()
    {
        $datos        = $this->getInputData();
        $nombre       = trim((string) ($datos['nombre'] ?? ''));
        $correo       = mb_strtolower(trim((string) ($datos['correo'] ?? '')));
        $contrasena   = (string) ($datos['contrasena'] ?? '');
        $rolId        = (int) ($datos['rol_id'] ?? 0);
        $puesto       = trim((string) ($datos['puesto'] ?? ''));
        $telefono     = trim((string) ($datos['telefono'] ?? ''));
        $fechaIngreso = trim((string) ($datos['fecha_ingreso'] ?? date('Y-m-d')));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios (no números ni símbolos).';
        }
        if ($puesto !== '' && ! $this->esSoloLetras($puesto)) {
            $errores['puesto'] = 'El puesto solo puede contener letras y espacios.';
        }
        if ($telefono !== '' && (! $this->esSoloDigitos($telefono) || strlen($telefono) !== 10)) {
            $errores['telefono'] = 'El teléfono debe contener exactamente 10 dígitos numéricos (sin letras).';
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ingresa un correo electrónico con formato válido.';
        }
        if (strlen($contrasena) < 8 || ! preg_match('/[A-Za-z]/', $contrasena) || ! preg_match('/[0-9]/', $contrasena)) {
            $errores['contrasena'] = 'La contraseña debe tener mínimo 8 caracteres, al menos una letra y un número.';
        }

        $rolModel = new RolModel();
        $rol = $rolModel->find($rolId);
        if (! $rol) {
            $errores['rol_id'] = 'Selecciona un rol existente en el sistema.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos del formulario.', $errores, 422);
        }

        $usuarioModel = new UsuarioModel();
        if ($usuarioModel->where('correo', $correo)->countAllResults() > 0) {
            return $this->respondError(
                'El correo ya está registrado.',
                ['correo' => 'Este correo electrónico ya existe en el sistema.'],
                409
            );
        }

        $db = Database::connect();
        $db->transStart();

        $usuarioModel->insert([
            'rol_id'     => $rolId,
            'nombre'     => $nombre,
            'correo'     => $correo,
            'contrasena' => password_hash($contrasena, PASSWORD_DEFAULT), // RN-01
            'estado'     => 'activo',
        ]);
        $idUsuario = (int) $usuarioModel->getInsertID();

        // RN-05: Si es personal operativo (roles 1..4), vincular en la tabla empleados
        if ($rolId >= 1 && $rolId <= 4) {
            $empleadoModel = new EmpleadoModel();
            $empleadoModel->insert([
                'usuario_id'    => $idUsuario,
                'puesto'        => $puesto !== '' ? $puesto : $rol['nombre_rol'],
                'telefono'      => strlen($telefono) === 10 ? $telefono : '4830000000',
                'fecha_ingreso' => $fechaIngreso !== '' ? $fechaIngreso : date('Y-m-d'),
            ]);
        } elseif ($rolId === 5) {
            // Si es Cliente, asegurar registro en la tabla clientes
            $clienteModel = new ClienteModel();
            if ($clienteModel->where('correo', $correo)->countAllResults() === 0) {
                $clienteModel->insert([
                    'nombre'   => $nombre,
                    'telefono' => strlen($telefono) === 10 ? $telefono : '0000000000',
                    'correo'   => $correo,
                    'estado'   => 'activo',
                ]);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->respondError('No fue posible registrar el usuario.', [], 500);
        }

        return $this->respondSuccess(
            'Usuario registrado correctamente.',
            [
                'id_usuario' => $idUsuario,
                'nombre'     => $nombre,
                'correo'     => $correo,
                'rol_id'     => $rolId,
                'nombre_rol' => $rol['nombre_rol'],
                'estado'     => 'activo',
            ],
            201
        );
    }

    /**
     * Actualiza los datos de un usuario (y opcionalmente su contraseña si se proporciona).
     */
    public function actualizar($id = null)
    {
        $idUsuario = (int) $id;
        $usuarioModel = new UsuarioModel();
        $actual = $usuarioModel->find($idUsuario);

        if (! $actual) {
            return $this->respondError('El usuario especificado no existe.', [], 404);
        }

        $datos      = $this->getInputData();
        $nombre     = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $correo     = mb_strtolower(trim((string) ($datos['correo'] ?? $actual['correo'])));
        $rolId      = (int) ($datos['rol_id'] ?? $actual['rol_id']);
        $contrasena = (string) ($datos['contrasena'] ?? '');
        $puesto     = trim((string) ($datos['puesto'] ?? ''));
        $telefono   = trim((string) ($datos['telefono'] ?? ''));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios.';
        }
        if ($puesto !== '' && ! $this->esSoloLetras($puesto)) {
            $errores['puesto'] = 'El puesto solo puede contener letras y espacios.';
        }
        if ($telefono !== '' && (! $this->esSoloDigitos($telefono) || strlen($telefono) !== 10)) {
            $errores['telefono'] = 'El teléfono debe contener exactamente 10 dígitos numéricos.';
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ingresa un correo electrónico válido.';
        }

        $duplicado = $usuarioModel->where('correo', $correo)->where('id_usuario !=', $idUsuario)->countAllResults();
        if ($duplicado > 0) {
            $errores['correo'] = 'Este correo ya pertenece a otro usuario.';
        }

        if ($contrasena !== '') {
            if (strlen($contrasena) < 8 || ! preg_match('/[A-Za-z]/', $contrasena) || ! preg_match('/[0-9]/', $contrasena)) {
                $errores['contrasena'] = 'La nueva contraseña debe tener mínimo 8 caracteres, al menos una letra y un número.';
            }
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos modificados.', $errores, 422);
        }

        $camposUpdate = [
            'nombre' => $nombre,
            'correo' => $correo,
            'rol_id' => $rolId,
        ];

        if ($contrasena !== '') {
            $camposUpdate['contrasena'] = password_hash($contrasena, PASSWORD_DEFAULT);
        }

        $db = Database::connect();
        $db->transStart();

        $usuarioModel->update($idUsuario, $camposUpdate);

        if ($rolId >= 1 && $rolId <= 4) {
            $empleadoModel = new EmpleadoModel();
            $emp = $empleadoModel->buscarPorUsuarioId($idUsuario);
            if ($emp) {
                $empleadoModel->update((int) $emp['id_empleado'], [
                    'puesto'   => $puesto !== '' ? $puesto : $emp['puesto'],
                    'telefono' => strlen($telefono) === 10 ? $telefono : $emp['telefono'],
                ]);
            } else {
                $empleadoModel->insert([
                    'usuario_id'    => $idUsuario,
                    'puesto'        => $puesto !== '' ? $puesto : 'Operativo',
                    'telefono'      => strlen($telefono) === 10 ? $telefono : '4830000000',
                    'fecha_ingreso' => date('Y-m-d'),
                ]);
            }
        }

        $db->transComplete();

        return $this->respondSuccess('Usuario actualizado correctamente.', ['id_usuario' => $idUsuario]);
    }

    /**
     * Activa o desactiva (baja lógica) una cuenta de usuario.
     */
    public function cambiarEstado($id = null)
    {
        $idUsuario = (int) $id;
        $usuarioModel = new UsuarioModel();
        $usuario = $usuarioModel->find($idUsuario);

        if (! $usuario) {
            return $this->respondError('El usuario no existe.', [], 404);
        }

        $sesion = $this->getUsuarioSesion();
        if ($sesion && $sesion['id_usuario'] === $idUsuario) {
            return $this->respondError('No puedes desactivar tu propia cuenta en sesión activa.');
        }

        $datos = $this->getInputData();
        $nuevoEstado = ($datos['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

        $usuarioModel->update($idUsuario, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            "Estado del usuario actualizado a '{$nuevoEstado}'.",
            ['id_usuario' => $idUsuario, 'estado' => $nuevoEstado]
        );
    }
}
