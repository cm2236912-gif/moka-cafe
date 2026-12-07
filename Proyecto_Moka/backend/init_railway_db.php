<?php

/**
 * Inicializador automático de base de datos para Railway MySQL.
 * Se ejecuta al arrancar el contenedor (start.sh) usando la red privada de Railway:
 * - Si MYSQLHOST / MYSQL_URL no están configurados, omite sin error.
 * - Si la tabla 'roles' ya existe, NO sobreescribe nada (preserva tus datos).
 * - Si la base de datos está vacía, importa automáticamente las 18 tablas y datos iniciales.
 */

$mysqlUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
$host     = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: '';
$port     = (int) (getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: 3306);
$user     = getenv('MYSQLUSER') ?: getenv('DB_USERNAME') ?: 'root';
$pass     = getenv('MYSQLPASSWORD');
if ($pass === false) {
    $pass = getenv('DB_PASSWORD');
}
if ($pass === false) {
    $pass = '';
}
$database = getenv('MYSQLDATABASE') ?: getenv('DB_DATABASE') ?: 'railway';

if ($host === '' && $mysqlUrl !== '') {
    $parts = parse_url($mysqlUrl);
    if (is_array($parts)) {
        $host     = (string) ($parts['host'] ?? '');
        $port     = (int) ($parts['port'] ?? 3306);
        $user     = (string) ($parts['user'] ?? 'root');
        $pass     = (string) ($parts['pass'] ?? '');
        $database = ltrim((string) ($parts['path'] ?? 'railway'), '/');
    }
}

if ($host === '') {
    echo "[Moka InitDB] Variables MySQL aún no vinculadas; omitiendo importación automática.\n";
    exit(0);
}

$sqlFile = __DIR__ . '/database_init.sql';
if (! is_file($sqlFile)) {
    echo "[Moka InitDB] No se encontró database_init.sql.\n";
    exit(0);
}

mysqli_report(MYSQLI_REPORT_OFF);

$mysqli = null;
for ($intento = 1; $intento <= 5; $intento++) {
    $conn = @new mysqli($host, $user, (string) $pass, $database, $port);
    if (! $conn->connect_errno) {
        $mysqli = $conn;
        break;
    }
    echo "[Moka InitDB] Intento {$intento}/5 conectando a {$host}:{$port} ({$conn->connect_error})...\n";
    sleep(2);
}

if (! $mysqli) {
    echo "[Moka InitDB] No se pudo conectar a MySQL todavía; Apache iniciará normalmente.\n";
    exit(0);
}

$mysqli->set_charset('utf8mb4');

$check = $mysqli->query("SHOW TABLES LIKE 'roles'");
if ($check && $check->num_rows > 0) {
    echo "[Moka InitDB] Base de datos '{$database}' ya inicializada (tablas existentes detectadas).\n";
    $check->free();
    $mysqli->close();
    exit(0);
}

echo "[Moka InitDB] Base de datos '{$database}' vacía. Importando 18 tablas y datos iniciales de Moka Café...\n";
$sql = (string) file_get_contents($sqlFile);

if (! $mysqli->multi_query($sql)) {
    echo "[Moka InitDB] Error al ejecutar SQL: {$mysqli->error}\n";
    $mysqli->close();
    exit(0);
}

do {
    if ($res = $mysqli->store_result()) {
        $res->free();
    }
    if ($mysqli->errno) {
        echo "[Moka InitDB] Error en sentencia SQL: {$mysqli->error}\n";
        break;
    }
} while ($mysqli->more_results() && $mysqli->next_result());

$tablasRes = $mysqli->query('SHOW TABLES');
$totalTablas = $tablasRes ? $tablasRes->num_rows : 0;
if ($tablasRes) {
    $tablasRes->free();
}

echo "[Moka InitDB] Importación finalizada correctamente. Total de tablas creadas: {$totalTablas}.\n";
$mysqli->close();
exit(0);
