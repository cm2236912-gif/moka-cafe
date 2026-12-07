<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * The directory that holds the Migrations
     * and Seeds directories.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Lets you choose which connection group to
     * use if no other is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * The default database connection.
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => '127.0.0.1',
        'username'     => 'root',
        'password'     => '12345',
        'database'     => 'moka_cafe_db',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [
            [
                'hostname' => '127.0.0.1',
                'username' => 'root',
                'password' => '',
                'database' => 'moka_cafe_db',
                'DBDriver' => 'MySQLi',
                'port'     => 3306,
                'charset'  => 'utf8mb4',
                'DBCollat' => 'utf8mb4_general_ci',
            ],
            [
                'hostname' => '127.0.0.1',
                'username' => 'root',
                'password' => '',
                'database' => 'moka_cafe_db',
                'DBDriver' => 'MySQLi',
                'port'     => 3307,
                'charset'  => 'utf8mb4',
                'DBCollat' => 'utf8mb4_general_ci',
            ],
        ],
        'port'         => 3306,
        'numberNative' => false,
    ];

    /**
     * This database connection is used when
     * running PHPUnit database tests.
     *
     * @var array<string, mixed>
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',  // Needed to ensure we're working correctly with prefixes live. DO NOT REMOVE FOR CI DEVS
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => 'utf8_general_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
    ];

    public function __construct()
    {
        parent::__construct();

        // Soporte automático para variables de entorno de Railway MySQL o hosting en la nube
        $mysqlUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: ($_ENV['MYSQL_URL'] ?? $_ENV['DATABASE_URL'] ?? '');
        $host     = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: ($_ENV['MYSQLHOST'] ?? $_ENV['DB_HOST'] ?? '');
        $user     = getenv('MYSQLUSER') ?: getenv('DB_USERNAME') ?: ($_ENV['MYSQLUSER'] ?? $_ENV['DB_USERNAME'] ?? '');
        $pass     = getenv('MYSQLPASSWORD');
        if ($pass === false) {
            $pass = getenv('DB_PASSWORD');
        }
        if ($pass === false) {
            $pass = $_ENV['MYSQLPASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? null;
        }
        $dbName   = getenv('MYSQLDATABASE') ?: getenv('DB_DATABASE') ?: ($_ENV['MYSQLDATABASE'] ?? $_ENV['DB_DATABASE'] ?? '');
        $port     = getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: ($_ENV['MYSQLPORT'] ?? $_ENV['DB_PORT'] ?? '');

        if ($host === '' && is_string($mysqlUrl) && $mysqlUrl !== '') {
            $parts = parse_url($mysqlUrl);
            if (is_array($parts)) {
                $host   = $parts['host'] ?? '';
                $user   = $parts['user'] ?? '';
                $pass   = $parts['pass'] ?? '';
                $dbName = ltrim((string) ($parts['path'] ?? ''), '/');
                $port   = (string) ($parts['port'] ?? '3306');
            }
        }

        if ($host !== '') {
            $this->default['hostname'] = (string) $host;
            if ($user !== '') {
                $this->default['username'] = (string) $user;
            }
            if ($pass !== null) {
                $this->default['password'] = (string) $pass;
            }
            if ($dbName !== '') {
                $this->default['database'] = (string) $dbName;
            }
            if ($port !== '') {
                $this->default['port'] = (int) $port;
            }
            // En la nube deshabilitamos los failovers locales de XAMPP
            $this->default['failover'] = [];
            $this->default['DBDebug']  = (ENVIRONMENT !== 'production');
        }

        // Ensure that we always set the database group to 'tests' if
        // we are currently running an automated test suite, so that
        // we don't overwrite live data on accident.
        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }
    }
}
