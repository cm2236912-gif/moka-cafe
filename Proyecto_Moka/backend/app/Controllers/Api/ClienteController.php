<?php

namespace App\Controllers\Api;

use App\Models\ClienteModel;

class ClienteController extends ApiBaseController
{
    public function listar()
    {
        $busqueda = trim((string) $this->request->getGet('q'));
        $clienteModel = new ClienteModel();

        return $this->respondSuccess(
            'Lista de clientes obtenida correctamente.',
            $clienteModel->listarConResumen($busqueda)
        );
    }

    public function historial($id = null)
    {
        $idCliente = (int) $id;
        $clienteModel = new ClienteModel();
        $cliente = $clienteModel->find($idCliente);

        if (! $cliente) {
            return $this->respondError('El cliente especificado no existe.', [], 404);
        }

        return $this->respondSuccess(
            'Historial del cliente obtenido correctamente.',
            [
                'cliente'   => $cliente,
                'historial' => $clienteModel->obtenerHistorial($idCliente),
            ]
        );
    }

    public function guardar()
    {
        $datos    = $this->getInputData();
        $nombre   = trim((string) ($datos['nombre'] ?? ''));
        $telefono = trim((string) ($datos['telefono'] ?? ''));
        $correo   = mb_strtolower(trim((string) ($datos['correo'] ?? '')));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre del cliente es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios (no números ni símbolos).';
        }
        if (! $this->esSoloDigitos($telefono) || strlen($telefono) !== 10) {
            $errores['telefono'] = 'El teléfono debe contener exactamente 10 dígitos numéricos (sin letras).';
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ingresa un correo electrónico con formato válido.';
        }

        $clienteModel = new ClienteModel();
        if ($correo !== '' && $clienteModel->where('correo', $correo)->countAllResults() > 0) {
            $errores['correo'] = 'Ya existe un cliente registrado con este correo electrónico.';
        }
        if ($telefono !== '' && $clienteModel->where('telefono', $telefono)->countAllResults() > 0) {
            $errores['telefono'] = 'Ya existe un cliente registrado con este número de teléfono.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos del cliente.', $errores, 422);
        }

        $clienteModel->insert([
            'nombre'   => $nombre,
            'telefono' => $telefono,
            'correo'   => $correo,
            'estado'   => 'activo',
        ]);

        $idCliente = (int) $clienteModel->getInsertID();

        return $this->respondSuccess(
            'Cliente registrado correctamente.',
            [
                'id_cliente' => $idCliente,
                'nombre'     => $nombre,
                'telefono'   => $telefono,
                'correo'     => $correo,
                'estado'     => 'activo',
            ],
            201
        );
    }

    public function actualizar($id = null)
    {
        $idCliente = (int) $id;
        $clienteModel = new ClienteModel();
        $actual = $clienteModel->find($idCliente);

        if (! $actual) {
            return $this->respondError('El cliente no existe.', [], 404);
        }

        $datos    = $this->getInputData();
        $nombre   = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $telefono = trim((string) ($datos['telefono'] ?? $actual['telefono']));
        $correo   = mb_strtolower(trim((string) ($datos['correo'] ?? $actual['correo'])));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios.';
        }
        if (! $this->esSoloDigitos($telefono) || strlen($telefono) !== 10) {
            $errores['telefono'] = 'El teléfono debe tener exactamente 10 dígitos numéricos.';
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'El correo electrónico no tiene un formato válido.';
        }

        if ($clienteModel->where('correo', $correo)->where('id_cliente !=', $idCliente)->countAllResults() > 0) {
            $errores['correo'] = 'Este correo ya pertenece a otro cliente.';
        }
        if ($clienteModel->where('telefono', $telefono)->where('id_cliente !=', $idCliente)->countAllResults() > 0) {
            $errores['telefono'] = 'Este teléfono ya pertenece a otro cliente.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los campos modificados.', $errores, 422);
        }

        $clienteModel->update($idCliente, [
            'nombre'   => $nombre,
            'telefono' => $telefono,
            'correo'   => $correo,
        ]);

        return $this->respondSuccess(
            'Cliente actualizado correctamente.',
            [
                'id_cliente' => $idCliente,
                'nombre'     => $nombre,
                'telefono'   => $telefono,
                'correo'     => $correo,
                'estado'     => $actual['estado'],
            ]
        );
    }

    public function cambiarEstado($id = null)
    {
        $idCliente = (int) $id;
        if ($idCliente === 1) {
            return $this->respondError('El Cliente de Mostrador predeterminado no puede desactivarse.');
        }

        $clienteModel = new ClienteModel();
        $actual = $clienteModel->find($idCliente);
        if (! $actual) {
            return $this->respondError('El cliente no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = ($datos['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

        $clienteModel->update($idCliente, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            "Cliente actualizado a estado '{$nuevoEstado}'.",
            ['id_cliente' => $idCliente, 'estado' => $nuevoEstado]
        );
    }
}
