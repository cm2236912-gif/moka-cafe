<?php

namespace App\Controllers\Api;

use App\Models\CategoriaModel;
use App\Models\ProductoModel;

class MenuController extends ApiBaseController
{
    /**
     * RF-05: Consulta del menú por categoría.
     * Devuelve únicamente productos activos con su precio promocional vigente de mayor beneficio
     * y su calificación promedio de reseñas.
     */
    public function listar()
    {
        $categoriaId = $this->request->getGet('categoria');
        $busqueda    = trim((string) $this->request->getGet('q'));

        $productoModel = new ProductoModel();
        $productos = $productoModel->listarProductosCompletos(
            $categoriaId ? (int) $categoriaId : null,
            $busqueda,
            true // RN-11: Solo productos activos
        );

        $categoriaModel = new CategoriaModel();
        $categorias = $categoriaModel->where('estado', 'activo')->orderBy('id_categoria', 'ASC')->findAll();

        return $this->respondSuccess(
            'Menú de productos activos obtenido correctamente.',
            [
                'categorias' => $categorias,
                'productos'  => $productos,
            ]
        );
    }
}
