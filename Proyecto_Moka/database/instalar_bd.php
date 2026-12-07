<?php
/**
 * Script de Instalación y Verificación de la Base de Datos: moka_cafe_db
 * Proyecto Final: Moka Café - Programación Web Avanzada
 */

mysqli_report(MYSQLI_REPORT_OFF);

$candidatos = [
    ['host' => '127.0.0.1', 'port' => 3307, 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => '12345'],
    ['host' => '127.0.0.1', 'port' => 3307, 'user' => 'root', 'pass' => '12345'],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => 'root'],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => '1234'],
    ['host' => '127.0.0.1', 'port' => 3306, 'user' => 'root', 'pass' => '123456'],
];

$conn = null;
$configActiva = null;

foreach ($candidatos as $cfg) {
    $c = @mysqli_connect($cfg['host'], $cfg['user'], $cfg['pass'], '', $cfg['port']);
    if ($c) {
        $conn = $c;
        $configActiva = $cfg;
        break;
    }
}

if (!$conn) {
    echo "ERROR: No se pudo conectar a MySQL en 3306 ni 3307.\n";
    exit(1);
}

mysqli_set_charset($conn, 'utf8mb4');
echo "CONEXION EXITOSA -> Host: {$configActiva['host']} | Puerto: {$configActiva['port']} | Usuario: {$configActiva['user']}\n";

$archivosSql = [
    __DIR__ . '/moka_cafe_db.sql',
    __DIR__ . '/moka_cafe_seed.sql'
];

foreach ($archivosSql as $archivo) {
    if (!file_exists($archivo)) {
        echo "ERROR: No existe el archivo $archivo\n";
        exit(1);
    }
    $sql = file_get_contents($archivo);
    if (!mysqli_multi_query($conn, $sql)) {
        echo "ERROR ejecutando " . basename($archivo) . ": " . mysqli_error($conn) . "\n";
        exit(1);
    }
    do {
        if ($res = mysqli_store_result($conn)) {
            mysqli_free_result($res);
        }
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));

    if (mysqli_errno($conn)) {
        echo "ERROR en sentencia de " . basename($archivo) . ": " . mysqli_error($conn) . "\n";
        exit(1);
    }
    echo "OK: Ejecutado correctamente " . basename($archivo) . "\n";
}

mysqli_select_db($conn, 'moka_cafe_db');
$resTablas = mysqli_query($conn, "SHOW TABLES");
$tablas = [];
while ($row = mysqli_fetch_row($resTablas)) {
    $tabla = $row[0];
    $resCount = mysqli_query($conn, "SELECT COUNT(*) FROM `$tabla`");
    $count = mysqli_fetch_row($resCount)[0];
    $tablas[] = "$tabla ($count registros)";
}

echo "TOTAL TABLAS CREADAS: " . count($tablas) . "\n";
foreach ($tablas as $idx => $info) {
    echo sprintf("  %02d. %s\n", $idx + 1, $info);
}

// Guardar configuración detectada para usarla en el .env de CodeIgniter 4
file_put_contents(__DIR__ . '/db_detected.json', json_encode($configActiva, JSON_PRETTY_PRINT));
mysqli_close($conn);
