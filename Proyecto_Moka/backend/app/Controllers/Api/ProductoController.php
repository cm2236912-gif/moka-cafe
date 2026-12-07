<?php

namespace App\Controllers\Api;

use App\Models\CategoriaModel;
use App\Models\IngredienteModel;
use App\Models\ProductoIngredienteModel;
use App\Models\ProductoModel;

class ProductoController extends ApiBaseController
{
    public function listar()
    {
        $categoriaId = $this->request->getGet('categoria_id');
        $busqueda    = trim((string) $this->request->getGet('q'));
        $soloActivos = $this->request->getGet('activos') === '1';

        $productoModel = new ProductoModel();
        $productos = $productoModel->listarProductosCompletos(
            $categoriaId ? (int) $categoriaId : null,
            $busqueda,
            $soloActivos
        );

        return $this->respondSuccess('Productos obtenidos correctamente.', $productos);
    }

    public function ingredientes()
    {
        $ingModel = new IngredienteModel();
        return $this->respondSuccess(
            'Ingredientes para receta obtenidos correctamente.',
            $ingModel->where('estado', 'activo')->orderBy('nombre', 'ASC')->findAll()
        );
    }

    public function guardar()
    {
        $datos       = $this->getInputData();
        $categoriaId = (int) ($datos['categoria_id'] ?? 0);
        $nombre      = trim((string) ($datos['nombre'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));
        $precioRaw   = $datos['precio'] ?? '';
        $recetaRaw   = $datos['receta'] ?? [];

        if (is_string($recetaRaw)) {
            $recetaRaw = json_decode($recetaRaw, true) ?: [];
        }

        $errores = [];
        $categoriaModel = new CategoriaModel();
        $categoria = $categoriaModel->find($categoriaId);

        if (! $categoria) {
            $errores['categoria_id'] = 'Selecciona una categoría existente.';
        }
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre del producto es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre del producto solo debe contener letras y espacios (no números ni símbolos).';
        }
        if (mb_strlen($descripcion) < 5) {
            $errores['descripcion'] = 'La descripción es obligatoria.';
        }
        if (! $this->esDecimalPositivo($precioRaw)) {
            $errores['precio'] = 'El precio debe ser un valor numérico mayor a $0.00 MXN (sin letras).';
        }

        $productoModel = new ProductoModel();
        if ($categoria && $nombre !== '' && $productoModel->existeNombreEnCategoria($nombre, $categoriaId)) {
            $errores['nombre'] = 'Ya existe un producto con ese nombre dentro de la misma categoría.';
        }

        $nombreImagen = 'cafe_americano.svg';
        $archivoImagen = $this->request->getFile('imagen');

        if ($archivoImagen && $archivoImagen->isValid() && ! $archivoImagen->hasMoved()) {
            $ext = strtolower($archivoImagen->getExtension());
            $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

            if (! in_array($ext, $permitidas, true)) {
                $errores['imagen'] = 'Formato de imagen no válido. Usa JPG, PNG, WEBP o SVG.';
            } elseif ($archivoImagen->getSizeByUnit('mb') > 2) {
                $errores['imagen'] = 'La imagen no debe superar los 2 MB.';
            } else {
                $dirDestino = FCPATH . 'uploads/productos';
                if (! is_dir($dirDestino)) {
                    mkdir($dirDestino, 0775, true);
                }
                $nombreImagen = $archivoImagen->getRandomName();
                $archivoImagen->move($dirDestino, $nombreImagen);
            }
        } elseif (! empty($datos['imagen_nombre'])) {
            $nombreImagen = basename((string) $datos['imagen_nombre']);
        }

        if (! empty($errores)) {
            return $this->respondError('No fue posible registrar el producto. Revisa los campos marcados.', $errores, 422);
        }

        $precio = round((float) $precioRaw, 2);

        $productoModel->insert([
            'categoria_id' => $categoriaId,
            'nombre'       => $nombre,
            'descripcion'  => $descripcion,
            'precio'       => $precio,
            'imagen'       => $nombreImagen,
            'estado'       => 'activo',
        ]);

        $idProducto = (int) $productoModel->getInsertID();

        if (! empty($recetaRaw) && is_array($recetaRaw)) {
            $recetaModel = new ProductoIngredienteModel();
            $recetaModel->actualizarRecetaProducto($idProducto, $recetaRaw);
        }

        return $this->respondSuccess(
            'Producto registrado correctamente.',
            [
                'id_producto'  => $idProducto,
                'categoria_id' => $categoriaId,
                'categoria'    => $categoria['nombre'],
                'nombre'       => $nombre,
                'descripcion'  => $descripcion,
                'precio'       => $precio,
                'imagen'       => $nombreImagen,
                'estado'       => 'activo',
            ],
            201
        );
    }

    public function actualizar($id = null)
    {
        $idProducto = (int) $id;
        $productoModel = new ProductoModel();
        $actual = $productoModel->find($idProducto);

        if (! $actual) {
            return $this->respondError('El producto especificado no existe.', [], 404);
        }

        $datos       = $this->getInputData();
        $categoriaId = (int) ($datos['categoria_id'] ?? $actual['categoria_id']);
        $nombre      = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $descripcion = trim((string) ($datos['descripcion'] ?? $actual['descripcion']));
        $precioRaw   = $datos['precio'] ?? $actual['precio'];
        $recetaRaw   = $datos['receta'] ?? null;

        if (is_string($recetaRaw)) {
            $recetaRaw = json_decode($recetaRaw, true) ?: [];
        }

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre del producto solo debe contener letras y espacios.';
        }
        if (! $this->esDecimalPositivo($precioRaw)) {
            $errores['precio'] = 'El precio debe ser un valor numérico mayor a $0.00 MXN.';
        }
        if ($productoModel->existeNombreEnCategoria($nombre, $categoriaId, $idProducto)) {
            $errores['nombre'] = 'Ya existe otro producto con ese nombre en la categoría seleccionada.';
        }

        $nombreImagen = $actual['imagen'];
        $archivoImagen = $this->request->getFile('imagen');

        if ($archivoImagen && $archivoImagen->isValid() && ! $archivoImagen->hasMoved()) {
            $ext = strtolower($archivoImagen->getExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                $errores['imagen'] = 'Formato de imagen inválido.';
            } elseif ($archivoImagen->getSizeByUnit('mb') > 2) {
                $errores['imagen'] = 'La imagen no debe exceder 2 MB.';
            } else {
                $dirDestino = FCPATH . 'uploads/productos';
                if (! is_dir($dirDestino)) {
                    mkdir($dirDestino, 0775, true);
                }
                $nombreImagen = $archivoImagen->getRandomName();
                $archivoImagen->move($dirDestino, $nombreImagen);
            }
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos modificados del producto.', $errores, 422);
        }

        $precio = round((float) $precioRaw, 2);

        $productoModel->update($idProducto, [
            'categoria_id' => $categoriaId,
            'nombre'       => $nombre,
            'descripcion'  => $descripcion,
            'precio'       => $precio,
            'imagen'       => $nombreImagen,
        ]);

        if (is_array($recetaRaw)) {
            $recetaModel = new ProductoIngredienteModel();
            $recetaModel->actualizarRecetaProducto($idProducto, $recetaRaw);
        }

        return $this->respondSuccess(
            'Producto actualizado correctamente.',
            [
                'id_producto'  => $idProducto,
                'categoria_id' => $categoriaId,
                'nombre'       => $nombre,
                'precio'       => $precio,
                'imagen'       => $nombreImagen,
                'estado'       => $actual['estado'],
            ]
        );
    }

    public function cambiarEstado($id = null)
    {
        $idProducto = (int) $id;
        $productoModel = new ProductoModel();
        $actual = $productoModel->find($idProducto);

        if (! $actual) {
            return $this->respondError('El producto no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = ($datos['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

        $productoModel->update($idProducto, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            $nuevoEstado === 'inactivo'
                ? 'Producto desactivado. Ya no aparecerá en el menú pero se conserva en reportes históricos.'
                : 'Producto reactivado y disponible en el menú.',
            ['id_producto' => $idProducto, 'estado' => $nuevoEstado]
        );
    }
}
