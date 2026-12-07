<?php

namespace App\Controllers\Api;

use App\Models\CategoriaModel;

class CategoriaController extends ApiBaseController
{
    public function listar()
    {
        $categoriaModel = new CategoriaModel();
        return $this->respondSuccess(
            'Categorías obtenidas correctamente.',
            $categoriaModel->listarConConteoProductos()
        );
    }

    public function guardar()
    {
        $datos       = $this->getInputData();
        $nombre      = trim((string) ($datos['nombre'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre de la categoría es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre de la categoría solo puede contener letras y espacios (no números ni símbolos).';
        }
        if (mb_strlen($descripcion) < 5) {
            $errores['descripcion'] = 'Ingresa una descripción breve de la categoría.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos de la categoría.', $errores, 422);
        }

        $categoriaModel = new CategoriaModel();
        $existe = $categoriaModel->where('LOWER(nombre)', mb_strtolower($nombre))->countAllResults();
        if ($existe > 0) {
            return $this->respondError(
                'Ya existe una categoría con ese nombre.',
                ['nombre' => 'El nombre de la categoría debe ser único.'],
                409
            );
        }

        $categoriaModel->insert([
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
            'estado'      => 'activo',
        ]);

        $idCategoria = (int) $categoriaModel->getInsertID();

        return $this->respondSuccess(
            'Categoría registrada correctamente.',
            [
                'id_categoria'    => $idCategoria,
                'nombre'          => $nombre,
                'descripcion'     => $descripcion,
                'estado'          => 'activo',
                'total_productos' => 0,
            ],
            201
        );
    }

    public function actualizar($id = null)
    {
        $idCategoria = (int) $id;
        $categoriaModel = new CategoriaModel();
        $actual = $categoriaModel->find($idCategoria);

        if (! $actual) {
            return $this->respondError('La categoría no existe.', [], 404);
        }

        $datos       = $this->getInputData();
        $nombre      = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $descripcion = trim((string) ($datos['descripcion'] ?? $actual['descripcion']));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre de la categoría es obligatorio.';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre de la categoría solo puede contener letras y espacios.';
        }
        if (mb_strlen($descripcion) < 5) {
            $errores['descripcion'] = 'La descripción es obligatoria.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos modificados.', $errores, 422);
        }

        $duplicada = $categoriaModel->where('LOWER(nombre)', mb_strtolower($nombre))
            ->where('id_categoria !=', $idCategoria)
            ->countAllResults();

        if ($duplicada > 0) {
            return $this->respondError('Ya existe otra categoría con ese nombre.', ['nombre' => 'Nombre duplicado'], 409);
        }

        $categoriaModel->update($idCategoria, [
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
        ]);

        return $this->respondSuccess('Categoría actualizada correctamente.', [
            'id_categoria' => $idCategoria,
            'nombre'       => $nombre,
            'descripcion'  => $descripcion,
        ]);
    }

    public function cambiarEstado($id = null)
    {
        $idCategoria = (int) $id;
        $categoriaModel = new CategoriaModel();
        $actual = $categoriaModel->find($idCategoria);

        if (! $actual) {
            return $this->respondError('La categoría no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = ($datos['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

        $categoriaModel->update($idCategoria, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            "Categoría marcada como '{$nuevoEstado}'.",
            ['id_categoria' => $idCategoria, 'estado' => $nuevoEstado]
        );
    }
}
