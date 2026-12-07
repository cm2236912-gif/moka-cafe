<?php

namespace App\Models;

use CodeIgniter\Model;

class MovimientoInventarioModel extends Model
{
    protected $table            = 'movimientos_inventario';
    protected $primaryKey       = 'id_movimiento';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'ingrediente_id',
        'tipo_movimiento',
        'cantidad',
        'motivo',
        'fecha',
        'usuario_id',
    ];

    public function listarMovimientosCompletos(int $limite = 100): array
    {
        return $this->db->table('movimientos_inventario m')
            ->select('m.*, i.nombre AS ingrediente_nombre, i.unidad_medida, u.nombre AS usuario_nombre')
            ->join('ingredientes i', 'i.id_ingrediente = m.ingrediente_id', 'inner')
            ->join('usuarios u', 'u.id_usuario = m.usuario_id', 'inner')
            ->orderBy('m.fecha', 'DESC')
            ->orderBy('m.id_movimiento', 'DESC')
            ->limit($limite)
            ->get()
            ->getResultArray();
    }

    /**
     * Registra un movimiento de inventario (entrada/salida) y actualiza stock_actual en transacción.
     */
    public function registrarMovimientoTransaccional(int $ingredienteId, string $tipo, float $cantidad, string $motivo, int $usuarioId): array
    {
        $ingrediente = $this->db->table('ingredientes')
            ->where('id_ingrediente', $ingredienteId)
            ->get()
            ->getRowArray();

        if (! $ingrediente) {
            return ['success' => false, 'message' => 'El ingrediente seleccionado no existe.'];
        }

        if ($cantidad <= 0) {
            return ['success' => false, 'message' => 'La cantidad del movimiento debe ser mayor a 0.'];
        }

        $stockActual = (float) $ingrediente['stock_actual'];
        $stockMinimo = (float) $ingrediente['stock_minimo'];

        if ($tipo === 'salida' && $cantidad > $stockActual) {
            return [
                'success' => false,
                'message' => "Stock insuficiente para {$ingrediente['nombre']}. Existencia actual: {$stockActual} {$ingrediente['unidad_medida']}.",
            ];
        }

        $nuevoStock = ($tipo === 'entrada')
            ? round($stockActual + $cantidad, 2)
            : round($stockActual - $cantidad, 2);

        $this->db->transStart();

        $this->insert([
            'ingrediente_id'  => $ingredienteId,
            'tipo_movimiento' => $tipo,
            'cantidad'        => $cantidad,
            'motivo'          => trim($motivo),
            'usuario_id'      => $usuarioId,
        ]);

        $idMov = $this->getInsertID();

        $this->db->table('ingredientes')
            ->where('id_ingrediente', $ingredienteId)
            ->update(['stock_actual' => $nuevoStock]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Error de base de datos al registrar el movimiento de inventario.'];
        }

        return [
            'success' => true,
            'message' => 'Movimiento de inventario registrado correctamente.',
            'data'    => [
                'id_movimiento'  => $idMov,
                'ingrediente_id' => $ingredienteId,
                'nombre'         => $ingrediente['nombre'],
                'stock_anterior' => $stockActual,
                'stock_actual'   => $nuevoStock,
                'stock_minimo'   => $stockMinimo,
                'por_reponer'    => $nuevoStock <= $stockMinimo,
            ],
        ];
    }
}
