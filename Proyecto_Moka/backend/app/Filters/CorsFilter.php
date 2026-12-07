<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filtro global de CORS para permitir la comunicación segura entre
 * Vue.js 3 (alojado en Vercel o Vite local) y CodeIgniter 4 (Railway / XAMPP).
 */
class CorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $origin = trim((string) $request->getHeaderLine('Origin'));
        $response = service('response');

        $this->aplicarEncabezadosCors($response, $origin);

        // Responder inmediatamente a solicitudes preflight (OPTIONS)
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return $response->setStatusCode(204)->setBody('');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $origin = trim((string) $request->getHeaderLine('Origin'));
        $this->aplicarEncabezadosCors($response, $origin);

        return $response;
    }

    private function aplicarEncabezadosCors(ResponseInterface $response, string $origin): void
    {
        if ($origin !== '' && $this->origenPermitido($origin)) {
            $response->setHeader('Access-Control-Allow-Origin', $origin);
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
            $response->setHeader('Vary', 'Origin');
        }

        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader(
            'Access-Control-Allow-Headers',
            'Content-Type, Authorization, X-Requested-With, Accept, Origin'
        );
        $response->setHeader('Access-Control-Max-Age', '86400');
    }

    private function origenPermitido(string $origin): bool
    {
        $configEnv = (string) (getenv('CORS_ALLOWED_ORIGINS') ?: ($_ENV['CORS_ALLOWED_ORIGINS'] ?? ''));

        // Orígenes locales permitidos siempre para desarrollo
        $lista = [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            'http://localhost:4173',
            'http://localhost',
            'http://127.0.0.1',
        ];

        if ($configEnv !== '') {
            foreach (explode(',', $configEnv) as $item) {
                $limpio = rtrim(trim($item), '/');
                if ($limpio !== '') {
                    $lista[] = $limpio;
                }
            }
        } else {
            // Si aún no se configura la variable en Railway, permitir subdominios HTTPS de Vercel
            $lista[] = 'https://*.vercel.app';
        }

        $originLimpio = rtrim($origin, '/');

        foreach ($lista as $patron) {
            if ($patron === '*') {
                return true;
            }
            if (strcasecmp($originLimpio, $patron) === 0) {
                return true;
            }
            if (strpos($patron, '*') !== false) {
                $regex = '/^' . str_replace('\*', '[^\/]+', preg_quote($patron, '/')) . '$/i';
                if (preg_match($regex, $originLimpio)) {
                    return true;
                }
            }
        }

        return false;
    }
}
