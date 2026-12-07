<?php

namespace App\Controllers\Api;

use App\Models\IngredienteModel;
use App\Models\MovimientoInventarioModel;

class InventarioController extends ApiBaseController
{
    public function listarIngredientes()
    {
        $ingredienteModel = new IngredienteModel();
        return $this->respondSuccess(
            'Existencias de inventario obtenidas correctamente.',
            $ingredienteModel->listarConEstadoReposicion()
        );
    }

    public function alertas()
    {
        $ingredienteModel = new IngredienteModel();
        return $this->respondSuccess(
            'Alertas de stock bajo obtenidas correctamente.',
            $ingredienteModel->listarAlertasStockBajo()
        );
    }

    public function listarMovimientos()
    {
        $movModel = new MovimientoInventarioModel();
        return $this->respondSuccess(
            'Historial de movimientos de inventario obtenido correctamente.',
            $movModel->listarMovimientosCompletos()
        );
    }

    public function guardarIngrediente()
    {
        $datos           = $this->getInputData();
        $nombre          = trim((string) ($datos['nombre'] ?? ''));
        $unidadMedida    = trim((string) ($datos['unidad_medida'] ?? 'gramos'));
        $stockActualRaw  = $datos['stock_actual'] ?? '';
        $stockMinimoRaw  = $datos['stock_minimo'] ?? '';

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre del ingrediente es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre del ingrediente solo puede contener letras y espacios (sin números ni símbolos).';
        }
        if (! in_array($unidadMedida, ['gramos', 'mililitros', 'piezas', 'porciones'], true)) {
            $errores['unidad_medida'] = 'Selecciona una unidad de medida válida.';
        }
        if (! $this->esDecimalNoNegativo($stockActualRaw)) {
            $errores['stock_actual'] = 'El stock inicial debe ser un número válido mayor o igual a 0 (sin letras).';
        }
        if (! $this->esDecimalNoNegativo($stockMinimoRaw)) {
            $errores['stock_minimo'] = 'El stock mínimo debe ser un número válido mayor o igual a 0 (sin letras).';
        }

        $ingredienteModel = new IngredienteModel();
        if (empty($errores['nombre']) && $ingredienteModel->where('LOWER(nombre)', mb_strtolower($nombre))->countAllResults() > 0) {
            $errores['nombre'] = 'Ya existe un ingrediente registrado con este nombre.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos del ingrediente.', $errores, 422);
        }

        $stockActual = round((float) $stockActualRaw, 2);
        $stockMinimo = round((float) $stockMinimoRaw, 2);

        $ingredienteModel->insert([
            'nombre'        => $nombre,
            'unidad_medida' => $unidadMedida,
            'stock_actual'  => $stockActual,
            'stock_minimo'  => $stockMinimo,
            'estado'        => 'activo',
        ]);

        $idIngrediente = (int) $ingredienteModel->getInsertID();

        if ($stockActual > 0) {
            $sesion = $this->getUsuarioSesion();
            $movModel = new MovimientoInventarioModel();
            $movModel->insert([
                'ingrediente_id'  => $idIngrediente,
                'tipo_movimiento' => 'entrada',
                'cantidad'        => $stockActual,
                'motivo'          => 'Inventario inicial al registrar ingrediente',
                'usuario_id'      => $sesion ? $sesion['id_usuario'] : 1,
            ]);
        }

        return $this->respondSuccess(
            'Ingrediente registrado correctamente en inventario.',
            [
                'id_ingrediente' => $idIngrediente,
                'nombre'         => $nombre,
                'unidad_medida'  => $unidadMedida,
                'stock_actual'   => $stockActual,
                'stock_minimo'   => $stockMinimo,
                'por_reponer'    => $stockActual <= $stockMinimo,
                'estado'         => 'activo',
            ],
            201
        );
    }

    public function actualizarIngrediente($id = null)
    {
        $idIngrediente = (int) $id;
        $ingredienteModel = new IngredienteModel();
        $actual = $ingredienteModel->find($idIngrediente);

        if (! $actual) {
            return $this->respondError('El ingrediente no existe.', [], 404);
        }

        $datos          = $this->getInputData();
        $nombre         = trim((string) ($datos['nombre'] ?? $actual['nombre']));
        $unidadMedida   = trim((string) ($datos['unidad_medida'] ?? $actual['unidad_medida']));
        $stockMinimoRaw = $datos['stock_minimo'] ?? $actual['stock_minimo'];
        $estado         = trim((string) ($datos['estado'] ?? $actual['estado']));

        $errores = [];
        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre del ingrediente solo puede contener letras y espacios.';
        }
        if (! $this->esDecimalNoNegativo($stockMinimoRaw)) {
            $errores['stock_minimo'] = 'El stock mínimo debe ser un valor numérico mayor o igual a 0.';
        }

        $duplicado = $ingredienteModel->where('LOWER(nombre)', mb_strtolower($nombre))
            ->where('id_ingrediente !=', $idIngrediente)
            ->countAllResults();
        if ($duplicado > 0) {
            $errores['nombre'] = 'Ya existe otro ingrediente con este nombre.';
        }

        if (! empty($errores)) {
            return $this->respondError('Datos de ingrediente inválidos.', $errores, 422);
        }

        $ingredienteModel->update($idIngrediente, [
            'nombre'        => $nombre,
            'unidad_medida' => $unidadMedida,
            'stock_minimo'  => round((float) $stockMinimoRaw, 2),
            'estado'        => $estado === 'inactivo' ? 'inactivo' : 'activo',
        ]);

        return $this->respondSuccess('Ingrediente actualizado correctamente.');
    }

    public function registrarMovimiento()
    {
        $datos         = $this->getInputData();
        $ingredienteId = (int) ($datos['ingrediente_id'] ?? 0);
        $tipo          = mb_strtolower(trim((string) ($datos['tipo_movimiento'] ?? '')));
        $cantidadRaw   = $datos['cantidad'] ?? '';
        $motivo        = trim((string) ($datos['motivo'] ?? ''));

        $errores = [];
        if ($ingredienteId <= 0) {
            $errores['ingrediente_id'] = 'Selecciona un ingrediente.';
        }
        if (! in_array($tipo, ['entrada', 'salida'], true)) {
            $errores['tipo_movimiento'] = 'El tipo de movimiento debe ser entrada o salida.';
        }
        if (! $this->esDecimalPositivo($cantidadRaw)) {
            $errores['cantidad'] = 'La cantidad debe ser un número positivo mayor a 0 (sin letras).';
        }
        if (mb_strlen($motivo) < 3) {
            $errores['motivo'] = 'El motivo del movimiento es obligatorio.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los datos del movimiento de inventario.', $errores, 422);
        }

        $sesion = $this->getUsuarioSesion();
        $usuarioId = $sesion ? (int) $sesion['id_usuario'] : 1;

        $movModel = new MovimientoInventarioModel();
        $resultado = $movModel->registrarMovimientoTransaccional(
            $ingredienteId,
            $tipo,
            round((float) $cantidadRaw, 2),
            $motivo,
            $usuarioId
        );

        if (! $resultado['success']) {
            return $this->respondError($resultado['message'], [], 422);
        }

        return $this->respondSuccess($resultado['message'], $resultado['data'], 201);
    }
}
