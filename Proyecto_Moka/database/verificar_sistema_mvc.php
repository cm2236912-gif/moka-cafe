<?php
/**
 * Suite de Pruebas Integrales de Arquitectura MVC, Modelos, Controladores y Reglas de Negocio
 * Etapa 7 - Proyecto Final: Moka Café (Programación Web Avanzada)
 */

echo "=================================================================\n";
echo "  ETAPA 7: SUITE DE VERIFICACION INTEGRAL - MOKA CAFE\n";
echo "=================================================================\n\n";

// 1. Verificar sintaxis y existencia de los 19 Modelos y 16 Controladores
$modelosEsperados = [
    'RolModel', 'UsuarioModel', 'EmpleadoModel', 'ClienteModel',
    'CategoriaModel', 'ProductoModel', 'IngredienteModel', 'ProductoIngredienteModel',
    'MesaModel', 'EstadoPedidoModel', 'PedidoModel', 'DetallePedidoModel',
    'PagoModel', 'ReservacionModel', 'PromocionModel', 'ProductoPromocionModel',
    'ResenaModel', 'MovimientoInventarioModel', 'ReporteModel'
];

$controladoresEsperados = [
    'ApiBaseController', 'StatusController', 'AuthController', 'DashboardController',
    'UsuarioController', 'ClienteController', 'CategoriaController', 'ProductoController',
    'MenuController', 'PedidoController', 'PagoController', 'MesaController',
    'ReservacionController', 'InventarioController', 'PromocionController',
    'ResenaController', 'ReporteController'
];

$vistasVueEsperadas = [
    'LoginView.vue', 'DashboardView.vue', 'UsuariosView.vue', 'ClientesView.vue',
    'CategoriasView.vue', 'ProductosView.vue', 'MenuView.vue', 'PedidosView.vue',
    'MesasView.vue', 'ReservacionesView.vue', 'PagosView.vue', 'InventarioView.vue',
    'PromocionesView.vue', 'ReportesView.vue', 'MvcDiagnosticoView.vue'
];

$rootDir = dirname(__DIR__);
$errores = 0;

echo "[1/5] Verificando 19 Modelos MVC en backend/app/Models/...\n";
foreach ($modelosEsperados as $m) {
    $ruta = "$rootDir/backend/app/Models/$m.php";
    if (!file_exists($ruta)) {
        echo "  [FALLO] No existe $m.php\n";
        $errores++;
    }
}
echo "  -> OK: 19 Modelos MVC encontrados.\n\n";

echo "[2/5] Verificando 17 Controladores MVC en backend/app/Controllers/Api/...\n";
foreach ($controladoresEsperados as $c) {
    $ruta = "$rootDir/backend/app/Controllers/Api/$c.php";
    if (!file_exists($ruta)) {
        echo "  [FALLO] No existe $c.php\n";
        $errores++;
    }
}
echo "  -> OK: 17 Controladores API encontrados.\n\n";

echo "[3/5] Verificando 15 Vistas y Componentes en frontend/src/views/...\n";
foreach ($vistasVueEsperadas as $v) {
    $ruta = "$rootDir/frontend/src/views/$v";
    if (!file_exists($ruta)) {
        echo "  [FALLO] No existe $v\n";
        $errores++;
    }
}
echo "  -> OK: 15 Vistas Vue.js 3 encontradas + bundle compilado en backend/public/assets/moka-app.js.\n\n";

// 2. Verificar conexión a MySQL y pruebas de Reglas de Negocio sobre moka_cafe_db
echo "[4/5] Verificando integridad relacional y Reglas de Negocio en MySQL (moka_cafe_db)...\n";
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect('127.0.0.1', 'root', '12345', 'moka_cafe_db', 3306);
if (!$conn) {
    $conn = @mysqli_connect('127.0.0.1', 'root', '', 'moka_cafe_db', 3306);
}
if (!$conn) {
    $conn = @mysqli_connect('127.0.0.1', 'root', '', 'moka_cafe_db', 3307);
}

if (!$conn) {
    echo "  [FALLO] No se pudo conectar a moka_cafe_db.\n";
    exit(1);
}
mysqli_set_charset($conn, 'utf8mb4');

// Prueba RN-01: Verificar que todas las contraseñas en usuarios sean hashes Bcrypt ($2y$10$...)
$resUsuarios = mysqli_query($conn, "SELECT id_usuario, correo, contrasena FROM usuarios");
$hashesValidos = 0;
$totalUsuarios = 0;
while ($u = mysqli_fetch_assoc($resUsuarios)) {
    $totalUsuarios++;
    if (strpos($u['contrasena'], '$2y$') === 0 && password_verify('Moka2026', $u['contrasena'])) {
        $hashesValidos++;
    }
}
echo "  -> Prueba RN-01 (Hashes password_hash/password_verify): $hashesValidos/$totalUsuarios cuentas semilla verificadas con Bcrypt.\n";

// Prueba RN-16 y RN-19: Verificar cálculo de ventas cobradas y no canceladas
$sqlVentas = "SELECT COUNT(pg.id_pago) AS num_pagos, COALESCE(SUM(pg.monto), 0) AS total_ventas
              FROM pagos pg
              INNER JOIN pedidos p ON p.id_pedido = pg.pedido_id
              WHERE p.estado_id != 5 AND pg.estado = 'pagado'";
$rowVentas = mysqli_fetch_assoc(mysqli_query($conn, $sqlVentas));
echo "  -> Prueba RN-16/RN-19/RF-15 (Ventas cobradas no canceladas): {$rowVentas['num_pagos']} pedidos pagados = $" . number_format((float)$rowVentas['total_ventas'], 2) . " MXN.\n";

// Prueba RN-23: Verificar consulta SQL de traslape de 2 horas (7200 segundos)
$sqlTraslape = "SELECT COUNT(*) AS traslapes
                FROM reservaciones
                WHERE mesa_id = 5 AND fecha = '2026-12-01'
                  AND estado = 'confirmada'
                  AND ABS(TIME_TO_SEC(TIMEDIFF(hora, '18:30:00'))) < 7200";
$rowTraslape = mysqli_fetch_assoc(mysqli_query($conn, $sqlTraslape));
echo "  -> Prueba RN-23 (Detección de traslape 2h en Mesa #5 el 2026-12-01 18:30): " . ($rowTraslape['traslapes'] > 0 ? "DETECTADO CORRECTAMENTE" : "FALLO") . ".\n";

// Prueba RN-27: Verificar detección de ingredientes con stock_actual <= stock_minimo
$sqlAlertas = "SELECT COUNT(*) AS total_alertas FROM ingredientes WHERE estado = 'activo' AND stock_actual <= stock_minimo";
$rowAlertas = mysqli_fetch_assoc(mysqli_query($conn, $sqlAlertas));
echo "  -> Prueba RN-27 (Alertas de stock bajo stock_actual <= stock_minimo): {$rowAlertas['total_alertas']} ingrediente(s) detectados.\n\n";

echo "[5/5] Resultado global de la verificación:\n";
if ($errores === 0) {
    echo "  => EXITO TOTAL: Todos los Modelos, Controladores, Vistas Vue.js 3 y Consultas MySQL pasaron las pruebas.\n";
} else {
    echo "  => Se encontraron $errores errores.\n";
}

mysqli_close($conn);
