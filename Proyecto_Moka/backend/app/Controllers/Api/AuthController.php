<?php

namespace App\Controllers\Api;

use App\Libraries\AuthToken;
use App\Models\ClienteModel;
use App\Models\UsuarioModel;
use Config\Database;

class AuthController extends ApiBaseController
{
    private const MAX_INTENTOS_FALLIDOS = 5;    // RN-06
    private const TIEMPO_BLOQUEO_SEG    = 900;  // 15 minutos en segundos

    /**
     * RF-02: Inicio de sesión con validación de credenciales,
     * cuenta activa y bloqueo tras 5 intentos fallidos por 15 minutos,
     * expiración por inactividad de 30 minutos y aviso de 90 días.
     */
    public function login()
    {
        $datos      = $this->getInputData();
        $correo     = mb_strtolower(trim((string) ($datos['correo'] ?? '')));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        $errores = [];
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ingresa un correo electrónico con formato válido.';
        }
        if ($contrasena === '') {
            $errores['contrasena'] = 'Ingresa tu contraseña.';
        }

        if (! empty($errores)) {
            return $this->respondError('Por favor verifica los datos ingresados.', $errores, 422);
        }

        // RN-06: Verificar bloqueo temporal por 5 intentos fallidos consecutivos
        $cache = cache();
        $cacheKey = 'login_lock_' . md5($correo);
        $registroIntentos = $cache->get($cacheKey) ?: ['intentos' => 0, 'bloqueado_hasta' => 0];

        $ahora = time();
        if (! empty($registroIntentos['bloqueado_hasta']) && $registroIntentos['bloqueado_hasta'] > $ahora) {
            $minutosRestantes = (int) ceil(($registroIntentos['bloqueado_hasta'] - $ahora) / 60);
            return $this->respondError(
                "Cuenta bloqueada temporalmente por exceder 5 intentos fallidos. Intenta nuevamente en {$minutosRestantes} minuto(s).",
                ['bloqueo' => 'Cuenta bloqueada temporalmente por 15 minutos'],
                429
            );
        }

        $usuarioModel = new UsuarioModel();
        $usuario = $usuarioModel->buscarPorCorreoConRol($correo);

        // RN-01 y RF-02: Comparar con password_verify sin revelar cuál dato falló
        if (! $usuario || ! password_verify($contrasena, $usuario['contrasena'])) {
            $intentos = ((int) ($registroIntentos['intentos'] ?? 0)) + 1;
            $bloqueadoHasta = 0;

            if ($intentos >= self::MAX_INTENTOS_FALLIDOS) {
                $bloqueadoHasta = $ahora + self::TIEMPO_BLOQUEO_SEG;
            }

            $cache->save($cacheKey, [
                'intentos'        => $intentos,
                'bloqueado_hasta' => $bloqueadoHasta,
            ], self::TIEMPO_BLOQUEO_SEG);

            if ($bloqueadoHasta > 0) {
                return $this->respondError(
                    'Has alcanzado 5 intentos fallidos consecutivos. Tu cuenta se ha bloqueado temporalmente por 15 minutos.',
                    ['intentos' => 5],
                    429
                );
            }

            $restantes = self::MAX_INTENTOS_FALLIDOS - $intentos;
            return $this->respondError(
                "Credenciales incorrectas. Te quedan {$restantes} intento(s) antes del bloqueo temporal.",
                [],
                401
            );
        }

        // RN-06: Una cuenta con estado inactivo no puede iniciar sesión
        if ($usuario['estado'] !== 'activo') {
            return $this->respondError(
                'Esta cuenta se encuentra inactiva y no puede iniciar sesión. Contacta al administrador.',
                ['estado' => 'inactivo'],
                403
            );
        }

        // Limpiar contador de intentos fallidos al autenticar correctamente
        $cache->delete($cacheKey);

        // Si el usuario tiene rol Cliente y aún no existe en la tabla clientes, sincronizarlo
        $clienteId = $usuario['cliente_id'];
        if ($usuario['nombre_rol'] === 'Cliente' && empty($clienteId)) {
            $clienteModel = new ClienteModel();
            $clienteModel->insert([
                'nombre'   => $usuario['nombre'],
                'telefono' => '0000000000',
                'correo'   => $usuario['correo'],
                'estado'   => 'activo',
            ]);
            $clienteId = (int) $clienteModel->getInsertID();
        }

        // RN-08: Verificar si la cuenta tiene más de 90 días para recomendar cambio de contraseña
        $fechaReg = strtotime((string) ($usuario['fecha_registro'] ?? 'now'));
        $diasDesdeRegistro = (int) floor(($ahora - $fechaReg) / 86400);
        $recomendarCambioPassword = $diasDesdeRegistro >= 90;

        // Guardar datos en la sesión de CodeIgniter 4
        $datosSesion = [
            'autenticado'      => true,
            'id_usuario'       => (int) $usuario['id_usuario'],
            'nombre'           => $usuario['nombre'],
            'correo'           => $usuario['correo'],
            'rol_id'           => (int) $usuario['rol_id'],
            'rol'              => $usuario['nombre_rol'],
            'empleado_id'      => $usuario['empleado_id'],
            'cliente_id'       => $clienteId,
            'ultima_actividad' => $ahora,
        ];

        session()->set($datosSesion);
        $token = AuthToken::generar($datosSesion);

        $rutaInicial = ($usuario['nombre_rol'] === 'Cliente') ? '/menu' : '/dashboard';

        return $this->respondSuccess(
            "¡Bienvenido(a) a Moka Café, {$usuario['nombre']}!",
            [
                'usuario'                    => $datosSesion,
                'token'                      => $token,
                'redirect'                   => $rutaInicial,
                'recomendar_cambio_password' => $recomendarCambioPassword,
            ]
        );
    }

    /**
     * RF-01: Registro público asíncrono para nuevos Clientes.
     * Aplica RN-01 (contraseña >= 8 caracteres con letra y número + password_hash),
     * RN-02 (correo único) y RN-04 (recibe exclusivamente el rol Cliente = 5).
     */
    public function registroCliente()
    {
        $datos      = $this->getInputData();
        $nombre     = trim((string) ($datos['nombre'] ?? ''));
        $telefono   = trim((string) ($datos['telefono'] ?? ''));
        $correo     = mb_strtolower(trim((string) ($datos['correo'] ?? '')));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        $errores = [];

        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre completo es obligatorio (mínimo 3 caracteres).';
        } elseif (! $this->esSoloLetras($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios (no números ni símbolos).';
        }
        if (! $this->esSoloDigitos($telefono) || strlen($telefono) !== 10) {
            $errores['telefono'] = 'El teléfono debe contener exactamente 10 dígitos numéricos (sin letras).';
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'Ingresa un correo electrónico válido.';
        }

        // RN-01: Mínimo 8 caracteres, al menos una letra y un número
        if (strlen($contrasena) < 8 || ! preg_match('/[A-Za-z]/', $contrasena) || ! preg_match('/[0-9]/', $contrasena)) {
            $errores['contrasena'] = 'La contraseña debe tener mínimo 8 caracteres e incluir al menos una letra y un número.';
        }

        if (! empty($errores)) {
            return $this->respondError('Verifica los campos marcados en el formulario.', $errores, 422);
        }

        $usuarioModel = new UsuarioModel();
        if ($usuarioModel->where('correo', $correo)->countAllResults() > 0) {
            return $this->respondError(
                'El correo ya está registrado en el sistema.',
                ['correo' => 'Este correo electrónico ya se encuentra en uso.'],
                409
            );
        }

        $db = Database::connect();
        $db->transStart();

        // RN-01: Guardar contraseña únicamente como hash
        // RN-04: Un cliente que se registra desde el formulario público solo recibe el rol Cliente (id_rol = 5)
        $usuarioModel->insert([
            'rol_id'     => 5,
            'nombre'     => $nombre,
            'correo'     => $correo,
            'contrasena' => password_hash($contrasena, PASSWORD_DEFAULT),
            'estado'     => 'activo',
        ]);
        $idUsuario = (int) $usuarioModel->getInsertID();

        // Crear o vincular su ficha en la tabla clientes para reservaciones y reseñas
        $clienteModel = new ClienteModel();
        $clienteExistente = $clienteModel->where('correo', $correo)->first();
        if ($clienteExistente) {
            $idCliente = (int) $clienteExistente['id_cliente'];
            $clienteModel->update($idCliente, [
                'nombre'   => $nombre,
                'telefono' => $telefono,
                'estado'   => 'activo',
            ]);
        } else {
            $clienteModel->insert([
                'nombre'   => $nombre,
                'telefono' => $telefono,
                'correo'   => $correo,
                'estado'   => 'activo',
            ]);
            $idCliente = (int) $clienteModel->getInsertID();
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->respondError('No fue posible completar el registro en la base de datos.', [], 500);
        }

        return $this->respondSuccess(
            'Cuenta de cliente registrada correctamente. Ya puedes iniciar sesión.',
            [
                'id_usuario' => $idUsuario,
                'id_cliente' => $idCliente,
                'nombre'     => $nombre,
                'correo'     => $correo,
                'rol'        => 'Cliente',
            ],
            201
        );
    }

    /**
     * RF-02: Cierre de sesión.
     */
    public function logout()
    {
        session()->destroy();
        return $this->respondSuccess('Sesión cerrada correctamente.');
    }

    /**
     * Verifica el estado actual de la sesión cuando el navegador carga o refresca la SPA.
     */
    public function sesion()
    {
        $session = session();
        $autenticadoPorToken = false;

        if (! $session->get('autenticado')) {
            $token = AuthToken::extraerDeRequest($this->request);
            $datosToken = AuthToken::verificar($token);
            if ($datosToken) {
                $session->set($datosToken);
                $autenticadoPorToken = true;
            }
        }

        if (! $session->get('autenticado')) {
            return $this->respondSuccess('Sin sesión activa.', ['usuario' => null]);
        }

        // Comprobar expiración por inactividad de 30 minutos (1800 s) en sesión por cookie
        $ultimaActividad = (int) $session->get('ultima_actividad');
        $ahora = time();
        if (! $autenticadoPorToken && $ultimaActividad > 0 && ($ahora - $ultimaActividad) > 1800) {
            $session->destroy();
            return $this->respondError(
                'La sesión se cerró automáticamente tras 30 minutos de inactividad.',
                ['session' => 'expirada'],
                401
            );
        }

        $session->set('ultima_actividad', $ahora);
        $usuario = $this->getUsuarioSesion();

        return $this->respondSuccess('Sesión activa.', [
            'usuario' => $usuario,
            'token'   => $usuario ? AuthToken::generar($usuario) : '',
        ]);
    }
}
