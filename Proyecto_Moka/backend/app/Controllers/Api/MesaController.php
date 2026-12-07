<?php

namespace App\Controllers\Api;

use App\Models\MesaModel;

class MesaController extends ApiBaseController
{
    public function listar()
    {
        $mesaModel = new MesaModel();
        return $this->respondSuccess(
            'Lista de mesas obtenida correctamente.',
            $mesaModel->listarOrdenadas()
        );
    }

    public function guardar()
    {
        $datos         = $this->getInputData();
        $numeroMesaRaw = $datos['numero_mesa'] ?? '';
        $capacidadRaw  = $datos['capacidad'] ?? '';

        $errores = [];
        if (! $this->esEnteroPositivo($numeroMesaRaw)) {
            $errores['numero_mesa'] = 'El número de mesa debe ser un número entero positivo (sin letras).';
        }
        if (! $this->esEnteroPositivo($capacidadRaw) || (int) $capacidadRaw > 20) {
            $errores['capacidad'] = 'La capacidad debe ser un número entero entre 1 y 20 personas.';
        }

        $numeroMesa = (int) $numeroMesaRaw;
        $capacidad  = (int) $capacidadRaw;

        $mesaModel = new MesaModel();
        if (empty($errores['numero_mesa']) && $mesaModel->where('numero_mesa', $numeroMesa)->countAllResults() > 0) {
            $errores['numero_mesa'] = "Ya existe registrada la Mesa #{$numeroMesa}.";
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos de la mesa.', $errores, 422);
        }

        $mesaModel->insert([
            'numero_mesa' => $numeroMesa,
            'capacidad'   => $capacidad,
            'estado'      => 'disponible',
        ]);

        $idMesa = (int) $mesaModel->getInsertID();

        return $this->respondSuccess(
            "Mesa #{$numeroMesa} registrada correctamente.",
            [
                'id_mesa'     => $idMesa,
                'numero_mesa' => $numeroMesa,
                'capacidad'   => $capacidad,
                'estado'      => 'disponible',
            ],
            201
        );
    }

    public function actualizar($id = null)
    {
        $idMesa = (int) $id;
        $mesaModel = new MesaModel();
        $actual = $mesaModel->find($idMesa);

        if (! $actual) {
            return $this->respondError('La mesa especificada no existe.', [], 404);
        }

        $datos         = $this->getInputData();
        $numeroMesaRaw = $datos['numero_mesa'] ?? $actual['numero_mesa'];
        $capacidadRaw  = $datos['capacidad'] ?? $actual['capacidad'];

        if (! $this->esEnteroPositivo($numeroMesaRaw) || ! $this->esEnteroPositivo($capacidadRaw) || (int) $capacidadRaw > 20) {
            return $this->respondError('El número de mesa y la capacidad (1-20) deben ser enteros positivos sin letras.', [], 422);
        }

        $numeroMesa = (int) $numeroMesaRaw;
        $capacidad  = (int) $capacidadRaw;

        $duplicada = $mesaModel->where('numero_mesa', $numeroMesa)->where('id_mesa !=', $idMesa)->countAllResults();
        if ($duplicada > 0) {
            return $this->respondError("El número de mesa #{$numeroMesa} ya está en uso.", ['numero_mesa' => 'Duplicado'], 409);
        }

        $mesaModel->update($idMesa, [
            'numero_mesa' => $numeroMesa,
            'capacidad'   => $capacidad,
        ]);

        return $this->respondSuccess(
            "Mesa #{$numeroMesa} actualizada correctamente.",
            [
                'id_mesa'     => $idMesa,
                'numero_mesa' => $numeroMesa,
                'capacidad'   => $capacidad,
                'estado'      => $actual['estado'],
            ]
        );
    }

    public function cambiarEstado($id = null)
    {
        $idMesa = (int) $id;
        $mesaModel = new MesaModel();
        $actual = $mesaModel->find($idMesa);

        if (! $actual) {
            return $this->respondError('La mesa especificada no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = mb_strtolower(trim((string) ($datos['estado'] ?? '')));
        $estadosValidos = ['disponible', 'ocupada', 'reservada'];

        if (! in_array($nuevoEstado, $estadosValidos, true)) {
            return $this->respondError('Estado de mesa inválido. Solo se permite: disponible, ocupada o reservada.');
        }

        if ($actual['estado'] === 'ocupada' && $nuevoEstado === 'ocupada') {
            return $this->respondError("La Mesa #{$actual['numero_mesa']} ya se encuentra ocupada.", ['estado' => 'La mesa ya está ocupada.'], 422);
        }

        $mesaModel->update($idMesa, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            "Mesa #{$actual['numero_mesa']} actualizada a estado '{$nuevoEstado}'.",
            [
                'id_mesa'     => $idMesa,
                'numero_mesa' => (int) $actual['numero_mesa'],
                'capacidad'   => (int) $actual['capacidad'],
                'estado'      => $nuevoEstado,
            ]
        );
    }
}
