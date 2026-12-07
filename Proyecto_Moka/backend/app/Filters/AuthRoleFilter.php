<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filtro de Autenticación y Control de Acceso Basado en Roles.
 * - Verifica que exista sesión activa.
 * - Cierra automáticamente la sesión tras 30 minutos (1800 s) de inactividad.
 * - Valida que el rol del usuario tenga permiso para la ruta solicitada.
 */
class AuthRoleFilter implements FilterInterface
{
    private const TIMEOUT_INACTIVIDAD = 1800; // 30 minutos en segundos

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $response = service('response');

        if (! $session->get('autenticado')) {
            return $response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Debes iniciar sesión para acceder a esta función.',
                'errors'  => ['auth' => 'No autenticado'],
            ]);
        }

        // RN-07: Verificar tiempo de inactividad (30 minutos)
        $ultimaActividad = (int) $session->get('ultima_actividad');
        $ahora = time();

        if ($ultimaActividad > 0 && ($ahora - $ultimaActividad) > self::TIMEOUT_INACTIVIDAD) {
            $session->destroy();
            return $response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Tu sesión se cerró automáticamente tras 30 minutos de inactividad.',
                'errors'  => ['session' => 'Sesión expirada por inactividad'],
            ]);
        }

        // Actualizar marca de tiempo de actividad
        $session->set('ultima_actividad', $ahora);

        // RN-04: Si la ruta especifica roles permitidos, comprobar que el usuario tenga uno de ellos
        if (! empty($arguments) && is_array($arguments)) {
            $rolActual = (string) $session->get('rol');
            if (! in_array($rolActual, $arguments, true)) {
                return $response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => "Acceso denegado: El rol '{$rolActual}' no tiene permisos para realizar esta operación.",
                    'errors'  => ['rol' => 'Permisos insuficientes'],
                ]);
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
