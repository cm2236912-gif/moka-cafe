<?php

namespace App\Controllers\Api;

use App\Models\ClienteModel;
use App\Models\ResenaModel;

class ResenaController extends ApiBaseController
{
    /**
     * RF-14: Lista las reseñas de todos los productos o de un producto específico.
     */
    public function listar()
    {
        $productoId = $this->request->getGet('producto_id');
        $resenaModel = new ResenaModel();

        return $this->respondSuccess(
            'Reseñas obtenidas correctamente.',
            $resenaModel->listarResenasCompletas($productoId ? (int) $productoId : null)
        );
    }

    /**
     * RF-14: Registra una reseña validando calificación de 1 a 5 y evitando duplicados del mismo cliente y producto.
     */
    public function guardar()
    {
        $datos        = $this->getInputData();
        $sesion       = $this->getUsuarioSesion();
        $productoId   = (int) ($datos['producto_id'] ?? 0);
        $calificacion = (int) ($datos['calificacion'] ?? 0);
        $comentario   = trim((string) ($datos['comentario'] ?? ''));

        // Obtener el cliente_id de la sesión (o vincularlo por correo si aún no lo tenía)
        $clienteId = (int) ($sesion['cliente_id'] ?? 0);
        if ($clienteId <= 0 && $sesion) {
            $clienteModel = new ClienteModel();
            $cli = $clienteModel->where('correo', $sesion['correo'])->first();
            if ($cli) {
                $clienteId = (int) $cli['id_cliente'];
            } else {
                $clienteModel->insert([
                    'nombre'   => $sesion['nombre'],
                    'telefono' => '0000000000',
                    'correo'   => $sesion['correo'],
                    'estado'   => 'activo',
                ]);
                $clienteId = (int) $clienteModel->getInsertID();
            }
            session()->set('cliente_id', $clienteId);
        }

        $errores = [];
        if ($productoId <= 0) {
            $errores['producto_id'] = 'Selecciona un producto válido.';
        }
        // RN-30: Calificación únicamente del 1 al 5
        if ($calificacion < 1 || $calificacion > 5) {
            $errores['calificacion'] = 'La calificación debe ser un número entero entre 1 y 5 estrellas.';
        }
        if (mb_strlen($comentario) < 5 || mb_strlen($comentario) > 255) {
            $errores['comentario'] = 'El comentario es obligatorio y debe tener entre 5 y 255 caracteres.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos de tu reseña.', $errores, 422);
        }

        $resenaModel = new ResenaModel();
        // RN-30: Un cliente solo puede reseñar una vez el mismo producto
        if ($resenaModel->yaExisteResena($clienteId, $productoId)) {
            return $this->respondError(
                'Ya has registrado una reseña para este producto anteriormente. Solo se permite una reseña por cliente y producto.',
                ['duplicado' => 'Reseña duplicada'],
                409
            );
        }

        $resenaModel->insert([
            'cliente_id'   => $clienteId,
            'producto_id'  => $productoId,
            'calificacion' => $calificacion,
            'comentario'   => $comentario,
        ]);

        $idResena = (int) $resenaModel->getInsertID();
        $nuevoPromedio = $resenaModel->obtenerPromedioProducto($productoId);

        return $this->respondSuccess(
            '¡Gracias por tu reseña! El promedio del producto se ha actualizado.',
            [
                'id_resena'         => $idResena,
                'producto_id'       => $productoId,
                'calificacion'      => $calificacion,
                'comentario'        => $comentario,
                'promedio_producto' => $nuevoPromedio,
            ],
            201
        );
    }
}
