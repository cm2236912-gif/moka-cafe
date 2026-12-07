<?php

namespace App\Models;

use CodeIgniter\Model;

class ReservacionModel extends Model
{
    protected $table            = 'reservaciones';
    protected $primaryKey       = 'id_reservacion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'cliente_id',
        'mesa_id',
        'fecha',
        'hora',
        'hora_fin',
        'personas',
        'estado',
    ];

    public function listarReservacionesCompletas(?string $fecha = null): array
    {
        $builder = $this->db->table('reservaciones r')
            ->select('r.*, COALESCE(r.hora_fin, ADDTIME(r.hora, "02:00:00")) AS hora_fin, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono, m.numero_mesa, m.capacidad')
            ->join('clientes c', 'c.id_cliente = r.cliente_id', 'inner')
            ->join('mesas m', 'm.id_mesa = r.mesa_id', 'inner')
            ->orderBy('r.fecha', 'ASC')
            ->orderBy('r.hora', 'ASC');

        if ($fecha !== null && $fecha !== '') {
            $builder->where('r.fecha', $fecha);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Verifica si existe traslape de horario [horaInicio, horaFin) en la misma mesa y fecha.
     * Dos intervalos [A_ini, A_fin) y [B_ini, B_fin) se traslapan si A_ini < B_fin AND A_fin > B_ini.
     */
    public function existeTraslapeHorario(int $mesaId, string $fecha, string $horaInicio, string $horaFin, ?int $excluirId = null): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM reservaciones
                WHERE mesa_id = ?
                  AND fecha = ?
                  AND estado IN ('confirmada', 'activa', 'pendiente')
                  AND hora < ?
                  AND COALESCE(hora_fin, ADDTIME(hora, '02:00:00')) > ?";
        $params = [$mesaId, $fecha, $horaFin, $horaInicio];

        if ($excluirId !== null) {
            $sql .= " AND id_reservacion != ?";
            $params[] = $excluirId;
        }

        $row = $this->db->query($sql, $params)->getRowArray();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    /**
     * Devuelve las mesas con capacidad suficiente que NO tienen traslape en el rango [horaInicio, horaFin).
     * Una mesa reservada en otro horario sigue estando disponible para horarios que no se cruzan.
     */
    public function obtenerMesasDisponibles(string $fecha, string $horaInicio, string $horaFin, int $personas = 1): array
    {
        $mesas = $this->db->table('mesas')
            ->where('capacidad >=', $personas)
            ->orderBy('numero_mesa', 'ASC')
            ->get()
            ->getResultArray();

        $disponibles = [];
        foreach ($mesas as $m) {
            $traslape = $this->existeTraslapeHorario((int) $m['id_mesa'], $fecha, $horaInicio, $horaFin);
            $m['disponible_horario'] = ! $traslape;
            if (! $traslape) {
                $disponibles[] = $m;
            }
        }

        return $disponibles;
    }

    /**
     * Cuenta si una mesa todavía tiene otras reservaciones activas/futuras confirmadas.
     */
    public function tieneOtrasReservacionesActivas(int $mesaId, ?int $excluirId = null): bool
    {
        $builder = $this->db->table('reservaciones')
            ->where('mesa_id', $mesaId)
            ->where('estado', 'confirmada')
            ->where("CONCAT(fecha, ' ', COALESCE(hora_fin, ADDTIME(hora, '02:00:00'))) >=", date('Y-m-d H:i:s'));

        if ($excluirId !== null) {
            $builder->where('id_reservacion !=', $excluirId);
        }

        return $builder->countAllResults() > 0;
    }
}
