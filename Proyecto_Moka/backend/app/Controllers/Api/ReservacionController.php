<?php

namespace App\Controllers\Api;

use App\Models\MesaModel;
use App\Models\ReservacionModel;

class ReservacionController extends ApiBaseController
{
    private const HORA_APERTURA = '09:00:00'; // Moka Café abre a las 9:00 a.m.
    private const HORA_CIERRE   = '22:00:00'; // Moka Café cierra a las 10:00 p.m.

    /**
     * Lista reservaciones (filtro opcional por fecha).
     */
    public function listar()
    {
        $fecha = trim((string) $this->request->getGet('fecha'));
        $reservacionModel = new ReservacionModel();
        $lista = $reservacionModel->listarReservacionesCompletas($fecha !== '' ? $fecha : null);

        $sesion = $this->getUsuarioSesion();
        if ($sesion && $sesion['rol'] === 'Cliente' && ! empty($sesion['cliente_id'])) {
            $cid = (int) $sesion['cliente_id'];
            $lista = array_values(array_filter($lista, static fn($r) => (int) $r['cliente_id'] === $cid));
        }

        return $this->respondSuccess('Reservaciones obtenidas correctamente.', $lista);
    }

    /**
     * Consulta las mesas libres en una fecha y rango [hora, hora_fin) dentro del horario 09:00 - 22:00.
     */
    public function disponibilidad()
    {
        $fecha      = trim((string) $this->request->getGet('fecha'));
        $hora       = $this->normalizarHora((string) $this->request->getGet('hora'));
        $horaFinRaw = (string) $this->request->getGet('hora_fin');
        $horaFin    = $horaFinRaw !== '' ? $this->normalizarHora($horaFinRaw) : $this->sumarHoras($hora, 2);
        $personas   = max(1, (int) $this->request->getGet('personas'));

        if ($fecha === '' || $hora === '') {
            return $this->respondError('Selecciona fecha y horario de entrada para consultar disponibilidad.');
        }

        if ($hora < self::HORA_APERTURA || $hora >= self::HORA_CIERRE) {
            return $this->respondError('Moka Café atiende únicamente de 09:00 a 22:00 hrs.', ['hora' => 'Fuera de horario de atención (09:00 a 22:00 hrs).'], 422);
        }

        if ($horaFin > self::HORA_CIERRE) {
            return $this->respondError('La hora de salida no puede exceder el horario de cierre (22:00 hrs).', ['hora_fin' => 'El horario de cierre es a las 22:00 hrs.'], 422);
        }

        if ($horaFin <= $hora) {
            return $this->respondError('La hora de salida debe ser posterior a la hora de entrada.', ['hora_fin' => 'Debe ser mayor a la hora de entrada.'], 422);
        }

        $reservacionModel = new ReservacionModel();
        $disponibles = $reservacionModel->obtenerMesasDisponibles($fecha, $hora, $horaFin, $personas);

        return $this->respondSuccess(
            'Disponibilidad de mesas verificada correctamente.',
            $disponibles
        );
    }

    /**
     * Registra una nueva reservación validando horario 09:00 - 22:00, hora de salida > entrada,
     * fecha/hora futuras, capacidad de la mesa, ausencia de traslape y actualizando el estado de la mesa a 'reservada'.
     */
    public function guardar()
    {
        $datos     = $this->getInputData();
        $sesion    = $this->getUsuarioSesion();
        $clienteId = (int) ($datos['cliente_id'] ?? 0);

        if ($sesion && $sesion['rol'] === 'Cliente' && ! empty($sesion['cliente_id'])) {
            $clienteId = (int) $sesion['cliente_id'];
        }

        $mesaId      = (int) ($datos['mesa_id'] ?? 0);
        $fecha       = trim((string) ($datos['fecha'] ?? ''));
        $hora        = $this->normalizarHora((string) ($datos['hora'] ?? ''));
        $horaFinRaw  = trim((string) ($datos['hora_fin'] ?? ''));
        $horaFin     = $horaFinRaw !== '' ? $this->normalizarHora($horaFinRaw) : $this->sumarHoras($hora, 2);
        $personasRaw = $datos['personas'] ?? '';
        $personas    = (int) $personasRaw;

        $errores = [];
        if ($clienteId <= 0) {
            $errores['cliente_id'] = 'Selecciona un cliente registrado.';
        }
        if ($mesaId <= 0) {
            $errores['mesa_id'] = 'Selecciona una mesa disponible en ese horario.';
        }
        if ($fecha === '') {
            $errores['fecha'] = 'La fecha es obligatoria.';
        }
        if ($hora === '') {
            $errores['hora'] = 'La hora de entrada es obligatoria.';
        }
        if ($horaFin === '') {
            $errores['hora_fin'] = 'La hora de salida es obligatoria.';
        }
        if (! $this->esEnteroPositivo($personasRaw)) {
            $errores['personas'] = 'El número de personas debe ser un número entero positivo (sin letras).';
        }

        // Validación de horario de operación de Moka Café: 09:00 a 22:00 hrs
        if ($hora !== '' && ($hora < self::HORA_APERTURA || $hora >= self::HORA_CIERRE)) {
            $errores['hora'] = 'Moka Café abre a las 09:00 hrs y cierra a las 22:00 hrs. Elige una hora de entrada válida.';
        }
        if ($horaFin !== '' && $horaFin > self::HORA_CIERRE) {
            $errores['hora_fin'] = 'La hora de salida no puede pasar de las 22:00 hrs (hora de cierre de Moka Café).';
        }
        if ($hora !== '' && $horaFin !== '' && $horaFin <= $hora) {
            $errores['hora_fin'] = 'La hora de salida debe ser posterior a la hora de entrada.';
        } elseif ($hora !== '' && $horaFin !== '') {
            $duracionMin = (strtotime("2000-01-01 {$horaFin}") - strtotime("2000-01-01 {$hora}")) / 60;
            if ($duracionMin < 30) {
                $errores['hora_fin'] = 'La reservación debe tener una duración mínima de 30 minutos.';
            } elseif ($duracionMin > 180) {
                $errores['hora_fin'] = 'La duración máxima permitida por reservación es de 3 horas.';
            }
        }

        // Fecha y hora futuras
        if ($fecha !== '' && $hora !== '' && empty($errores['hora'])) {
            $timestampReserva = strtotime("{$fecha} {$hora}");
            if ($timestampReserva === false || $timestampReserva <= time()) {
                $errores['fecha'] = 'La reservación debe programarse para una fecha y hora futuras.';
            }
        }

        $mesaModel = new MesaModel();
        $mesa = $mesaModel->find($mesaId);
        if (! $mesa) {
            $errores['mesa_id'] = 'La mesa seleccionada no existe.';
        } elseif ($personas > (int) $mesa['capacidad']) {
            $errores['personas'] = "La Mesa #{$mesa['numero_mesa']} tiene capacidad máxima para {$mesa['capacidad']} personas.";
        }

        if (! empty($errores)) {
            return $this->respondError('No fue posible registrar la reservación. Revisa los campos marcados.', $errores, 422);
        }

        // Verificar que NO exista traslape en el rango [hora, hora_fin)
        $reservacionModel = new ReservacionModel();
        if ($reservacionModel->existeTraslapeHorario($mesaId, $fecha, $hora, $horaFin)) {
            return $this->respondError(
                "La Mesa #{$mesa['numero_mesa']} ya está reservada en ese horario (" . substr($hora, 0, 5) . " - " . substr($horaFin, 0, 5) . "). Puedes elegir otro horario libre o seleccionar otra mesa.",
                ['mesa_id' => 'Mesa ya reservada en este horario.'],
                409
            );
        }

        $reservacionModel->insert([
            'cliente_id' => $clienteId,
            'mesa_id'    => $mesaId,
            'fecha'      => $fecha,
            'hora'       => $hora,
            'hora_fin'   => $horaFin,
            'personas'   => $personas,
            'estado'     => 'confirmada',
        ]);

        $idReservacion = (int) $reservacionModel->getInsertID();

        // Actualizar inmediatamente el estado de la mesa en Control de Mesas a 'reservada' si estaba disponible
        if ($mesa['estado'] === 'disponible') {
            $mesaModel->update($mesaId, ['estado' => 'reservada']);
        }

        return $this->respondSuccess(
            'Reservación confirmada correctamente y mesa marcada como reservada.',
            [
                'id_reservacion' => $idReservacion,
                'mesa_id'        => $mesaId,
                'mesa'           => (int) $mesa['numero_mesa'],
                'fecha'          => $fecha,
                'hora'           => $hora,
                'hora_fin'       => $horaFin,
                'personas'       => $personas,
                'estado'         => 'confirmada',
            ],
            201
        );
    }

    /**
     * Cancela o completa una reservación y libera la mesa a 'disponible' si ya no tiene otras reservaciones activas.
     */
    public function cambiarEstado($id = null)
    {
        $idReservacion = (int) $id;
        $reservacionModel = new ReservacionModel();
        $actual = $reservacionModel->find($idReservacion);

        if (! $actual) {
            return $this->respondError('La reservación no existe.', [], 404);
        }

        $datos = $this->getInputData();
        $nuevoEstado = mb_strtolower(trim((string) ($datos['estado'] ?? 'cancelada')));

        $reservacionModel->update($idReservacion, ['estado' => $nuevoEstado]);

        if ($nuevoEstado === 'cancelada' || $nuevoEstado === 'completada') {
            $mesaId = (int) $actual['mesa_id'];
            $mesaModel = new MesaModel();
            $mesa = $mesaModel->find($mesaId);
            if ($mesa && $mesa['estado'] === 'reservada' && ! $reservacionModel->tieneOtrasReservacionesActivas($mesaId, $idReservacion)) {
                $mesaModel->update($mesaId, ['estado' => 'disponible']);
            }
        }

        return $this->respondSuccess(
            "Reservación #{$idReservacion} actualizada a '{$nuevoEstado}'.",
            ['id_reservacion' => $idReservacion, 'estado' => $nuevoEstado]
        );
    }

    private function normalizarHora(string $hora): string
    {
        $h = trim($hora);
        if ($h === '') {
            return '';
        }
        if (preg_match('/^\d{2}:\d{2}$/', $h)) {
            return $h . ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $h)) {
            return $h;
        }
        return '';
    }

    private function sumarHoras(string $hora, int $horas): string
    {
        if ($hora === '') {
            return '';
        }
        $ts = strtotime("2000-01-01 {$hora}") + ($horas * 3600);
        $max = strtotime('2000-01-01 ' . self::HORA_CIERRE);
        return date('H:i:s', min($ts, $max));
    }
}
