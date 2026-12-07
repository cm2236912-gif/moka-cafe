<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\AuthToken;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador Base para todos los Endpoints AJAX/JSON de Moka Café (Unidades 2, 3 y 4).
 * Estandariza el formato JSON:
 *   Éxito: { "success": true, "message": "...", "data": { ... } }
 *   Error: { "success": false, "message": "...", "errors": { ... } }
 */
class ApiBaseController extends BaseController
{
    /**
     * Devuelve una respuesta JSON exitosa con estructura uniforme.
     */
    protected function respondSuccess(string $message, $data = null, int $statusCode = 200): ResponseInterface
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ];

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }

    /**
     * Devuelve una respuesta JSON de error con estructura uniforme.
     */
    protected function respondError(string $message, array $errors = [], int $statusCode = 400): ResponseInterface
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if (! empty($errors)) {
            $payload['errors'] = $errors;
        }

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }

    /**
     * Obtiene los datos enviados en el cuerpo de la petición (JSON o POST/FormData).
     */
    protected function getInputData(): array
    {
        $contentType = $this->request->getHeaderLine('Content-Type');
        if (stripos($contentType, 'application/json') !== false) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                return $json;
            }
        }

        $post = $this->request->getPost();
        if (! empty($post)) {
            return $post;
        }

        $rawInput = $this->request->getRawInput();
        return is_array($rawInput) ? $rawInput : [];
    }

    /**
     * Devuelve los datos del usuario autenticado actualmente en la sesión.
     */
    protected function getUsuarioSesion(): ?array
    {
        $session = session();
        if (! $session->get('autenticado')) {
            $token = AuthToken::extraerDeRequest($this->request);
            $datosToken = AuthToken::verificar($token);
            if ($datosToken) {
                $session->set($datosToken);
            } else {
                return null;
            }
        }

        return [
            'id_usuario'  => (int) $session->get('id_usuario'),
            'nombre'      => (string) $session->get('nombre'),
            'correo'      => (string) $session->get('correo'),
            'rol_id'      => (int) $session->get('rol_id'),
            'rol'         => (string) $session->get('rol'),
            'empleado_id' => $session->get('empleado_id') ? (int) $session->get('empleado_id') : null,
            'cliente_id'  => $session->get('cliente_id') ? (int) $session->get('cliente_id') : null,
        ];
    }

    /**
     * Verifica si el usuario en sesión posee alguno de los roles permitidos.
     */
    protected function tieneRolPermitido(array $rolesPermitidos): bool
    {
        $usuario = $this->getUsuarioSesion();
        if (! $usuario) {
            return false;
        }

        return in_array($usuario['rol'], $rolesPermitidos, true);
    }

    /**
     * Valida que un texto contenga únicamente letras (incluyendo acentos, ñ y espacios), sin números ni símbolos.
     */
    protected function esSoloLetras(string $texto): bool
    {
        return (bool) preg_match('/^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+$/u', trim($texto));
    }

    /**
     * Valida que un texto contenga únicamente dígitos numéricos (0-9).
     */
    protected function esSoloDigitos(string $texto): bool
    {
        return (bool) preg_match('/^\d+$/', trim($texto));
    }

    /**
     * Valida que un valor sea un número entero positivo (sin letras ni decimales).
     */
    protected function esEnteroPositivo($valor): bool
    {
        return (bool) preg_match('/^[1-9]\d*$/', trim((string) $valor));
    }

    /**
     * Valida que un valor sea numérico decimal positivo (sin letras).
     */
    protected function esDecimalPositivo($valor): bool
    {
        $texto = trim((string) $valor);
        return (bool) preg_match('/^\d+(\.\d{1,2})?$/', $texto) && (float) $texto > 0;
    }

    /**
     * Valida que un valor sea numérico decimal mayor o igual a cero (sin letras).
     */
    protected function esDecimalNoNegativo($valor): bool
    {
        $texto = trim((string) $valor);
        return (bool) preg_match('/^\d+(\.\d{1,2})?$/', $texto) && (float) $texto >= 0;
    }
}
