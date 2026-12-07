<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;

/**
 * Generador y verificador ligero de tokens firmados con HMAC-SHA256.
 * Permite mantener la sesión autenticada entre dominios separados
 * (Vue en Vercel <-> CodeIgniter 4 en Railway) incluso cuando el navegador
 * restringe cookies de terceros.
 */
class AuthToken
{
    private const TTL_SEGUNDOS = 7200; // 2 horas

    public static function generar(array $usuario): string
    {
        $ahora = time();
        $payload = [
            'autenticado'      => true,
            'id_usuario'       => (int) ($usuario['id_usuario'] ?? 0),
            'nombre'           => (string) ($usuario['nombre'] ?? ''),
            'correo'           => (string) ($usuario['correo'] ?? ''),
            'rol_id'           => (int) ($usuario['rol_id'] ?? 0),
            'rol'              => (string) ($usuario['rol'] ?? ''),
            'empleado_id'      => ! empty($usuario['empleado_id']) ? (int) $usuario['empleado_id'] : null,
            'cliente_id'       => ! empty($usuario['cliente_id']) ? (int) $usuario['cliente_id'] : null,
            'ultima_actividad' => $ahora,
            'iat'              => $ahora,
            'exp'              => $ahora + self::TTL_SEGUNDOS,
        ];

        $encoded = self::base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_UNICODE));
        $firma   = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::obtenerSecreto(), true));

        return $encoded . '.' . $firma;
    }

    public static function verificar(?string $token): ?array
    {
        if (! $token || strpos($token, '.') === false) {
            return null;
        }

        $partes = explode('.', trim($token), 2);
        if (count($partes) !== 2) {
            return null;
        }

        [$encoded, $firmaRecibida] = $partes;
        $firmaEsperada = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::obtenerSecreto(), true));

        if (! hash_equals($firmaEsperada, $firmaRecibida)) {
            return null;
        }

        $json = self::base64UrlDecode($encoded);
        $datos = json_decode($json, true);

        if (! is_array($datos) || empty($datos['autenticado']) || empty($datos['id_usuario'])) {
            return null;
        }

        if (! empty($datos['exp']) && (int) $datos['exp'] < time()) {
            return null;
        }

        return $datos;
    }

    public static function extraerDeRequest(RequestInterface $request): ?string
    {
        $authHeader = trim((string) $request->getHeaderLine('Authorization'));
        if ($authHeader === '' && ! empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
        }
        if ($authHeader === '' && ! empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        }

        if (stripos($authHeader, 'Bearer ') === 0) {
            return trim(substr($authHeader, 7));
        }

        if (method_exists($request, 'getGet')) {
            $tokenQuery = trim((string) $request->getGet('token'));
            if ($tokenQuery !== '') {
                return $tokenQuery;
            }
        }

        return null;
    }

    private static function obtenerSecreto(): string
    {
        $secret = getenv('APP_AUTH_SECRET') ?: getenv('encryption.key') ?: ($_ENV['APP_AUTH_SECRET'] ?? '');
        if ($secret !== '') {
            return (string) $secret;
        }

        // Clave determinista de respaldo para entornos de desarrollo local
        return hash('sha256', 'moka_cafe_hmac_key_2026_its_tamazunchale');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
