<?php

namespace App\Controllers\Api;

use App\Models\PromocionModel;

class PromocionController extends ApiBaseController
{
    /**
     * RF-13: Lista todas las promociones indicando si están vigentes o vencidas y sus productos asociados.
     */
    public function listar()
    {
        $promoModel = new PromocionModel();
        return $this->respondSuccess(
            'Promociones obtenidas correctamente.',
            $promoModel->listarConProductos()
        );
    }

    /**
     * RF-13: Crea una promoción validando fechas y reglas RN-24 y RN-25.
     */
    public function guardar()
    {
        $datos         = $this->getInputData();
        $nombre        = trim((string) ($datos['nombre'] ?? ''));
        $descripcion   = trim((string) ($datos['descripcion'] ?? ''));
        $tipoDescuento = mb_strtolower(trim((string) ($datos['tipo_descuento'] ?? 'porcentaje')));
        $valor         = (float) ($datos['valor'] ?? 0);
        $fechaInicio   = trim((string) ($datos['fecha_inicio'] ?? ''));
        $fechaFin      = trim((string) ($datos['fecha_fin'] ?? ''));
        $productosIds  = $datos['productos'] ?? [];

        if (is_string($productosIds)) {
            $productosIds = json_decode($productosIds, true) ?: [];
        }

        $errores = $this->validarPromocion($nombre, $descripcion, $tipoDescuento, $datos['valor'] ?? '', $fechaInicio, $fechaFin, $productosIds);
        $promoModel = new PromocionModel();
        if (empty($errores['nombre']) && $promoModel->where('LOWER(nombre)', mb_strtolower($nombre))->countAllResults() > 0) {
            $errores['nombre'] = 'Ya existe una promoción registrada con este nombre.';
        }
        if (! empty($errores)) {
            return $this->respondError('Verifica los datos de la promoción.', $errores, 422);
        }
        $idPromocion = $promoModel->guardarConProductos([
            'nombre'         => $nombre,
            'descripcion'    => $descripcion,
            'tipo_descuento' => $tipoDescuento,
            'valor'          => round($valor, 2),
            'fecha_inicio'   => $fechaInicio,
            'fecha_fin'      => $fechaFin,
            'estado'         => 'activa',
        ], $productosIds);

        if ($idPromocion <= 0) {
            return $this->respondError('No fue posible registrar la promoción en la base de datos.', [], 500);
        }

        return $this->respondSuccess(
            'Promoción creada correctamente.',
            [
                'id_promocion'        => $idPromocion,
                'nombre'              => $nombre,
                'tipo_descuento'      => $tipoDescuento,
                'valor'               => round($valor, 2),
                'productos_asociados' => count($productosIds),
            ],
            201
        );
    }

    /**
     * RF-13: Actualiza una promoción existente y sus productos asociados.
     */
    public function actualizar($id = null)
    {
        $idPromocion = (int) $id;
        $promoModel = new PromocionModel();
        $actual = $promoModel->find($idPromocion);

        if (! $actual) {
            return $this->respondError('La promoción especificada no existe.', [], 404);
        }

        $datos         = $this->getInputData();
        $nombre        = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $descripcion   = trim((string) ($datos['descripcion'] ?? $actual['descripcion']));
        $tipoDescuento = mb_strtolower(trim((string) ($datos['tipo_descuento'] ?? $actual['tipo_descuento'])));
        $valor         = (float) ($datos['valor'] ?? $actual['valor']);
        $fechaInicio   = trim((string) ($datos['fecha_inicio'] ?? $actual['fecha_inicio']));
        $fechaFin      = trim((string) ($datos['fecha_fin'] ?? $actual['fecha_fin']));
        $productosIds  = $datos['productos'] ?? [];

        if (is_string($productosIds)) {
            $productosIds = json_decode($productosIds, true) ?: [];
        }

        $errores = $this->validarPromocion($nombre, $descripcion, $tipoDescuento, $datos['valor'] ?? $actual['valor'], $fechaInicio, $fechaFin, $productosIds);
        if (empty($errores['nombre']) && $promoModel->where('LOWER(nombre)', mb_strtolower($nombre))->where('id_promocion !=', $idPromocion)->countAllResults() > 0) {
            $errores['nombre'] = 'Ya existe otra promoción con este nombre.';
        }
        if (! empty($errores)) {
            return $this->respondError('Verifica los campos modificados.', $errores, 422);
        }

        $promoModel->guardarConProductos([
            'nombre'         => $nombre,
            'descripcion'    => $descripcion,
            'tipo_descuento' => $tipoDescuento,
            'valor'          => round($valor, 2),
            'fecha_inicio'   => $fechaInicio,
            'fecha_fin'      => $fechaFin,
            'estado'         => $actual['estado'],
        ], $productosIds, $idPromocion);

        return $this->respondSuccess('Promoción actualizada correctamente.', ['id_promocion' => $idPromocion]);
    }

    public function cambiarEstado($id = null)
    {
        $idPromocion = (int) $id;
        $promoModel = new PromocionModel();
        $actual = $promoModel->find($idPromocion);

        if (! $actual) {
            return $this->respondError('La promoción no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = ($datos['estado'] ?? '') === 'inactiva' ? 'inactiva' : 'activa';

        $promoModel->update($idPromocion, ['estado' => $nuevoEstado]);

        return $this->respondSuccess(
            "Promoción marcada como '{$nuevoEstado}'.",
            ['id_promocion' => $idPromocion, 'estado' => $nuevoEstado]
        );
    }

    private function validarPromocion(string $nombre, string $descripcion, string $tipo, $valorRaw, string $inicio, string $fin, array $productos): array
    {
        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre de la promoción es obligatorio.';
        }
        if (mb_strlen($descripcion) < 5) {
            $errores['descripcion'] = 'Ingresa la descripción de la promoción.';
        }
        if (! $this->esDecimalPositivo($valorRaw)) {
            $errores['valor'] = 'El valor del descuento debe ser un número positivo válido (sin letras).';
        } else {
            $valor = (float) $valorRaw;
            if (! in_array($tipo, ['porcentaje', 'monto_fijo'], true)) {
                $errores['tipo_descuento'] = 'El tipo de descuento debe ser porcentaje o monto_fijo.';
            } elseif ($tipo === 'porcentaje' && ($valor < 1 || $valor > 100)) {
                $errores['valor'] = 'En descuento por porcentaje, el valor debe estar entre 1 y 100.';
            } elseif ($tipo === 'monto_fijo' && $valor <= 0) {
                $errores['valor'] = 'En descuento por monto fijo, el valor debe ser mayor a $0.00.';
            }
        }

        if ($inicio === '' || $fin === '') {
            $errores['fecha_inicio'] = 'Las fechas de inicio y fin son obligatorias.';
        } elseif ($fin < $inicio) {
            $errores['fecha_fin'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
        }

        if (empty($productos)) {
            $errores['productos'] = 'Selecciona al menos un producto activo para asociar a la promoción.';
        }

        return $errores;
    }
}
