<?php
/** Configuración local y conexión reutilizable a MariaDB. */
$localConfig = dirname(__DIR__) . '/config.local.php';
if (!is_file($localConfig)) {
    http_response_code(500);
    exit('Falta el archivo de conexión local.');
}
$dbConfig = require $localConfig;
date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']),
        'use_strict_mode' => true,
    ]);
}

function getDB(): PDO
{
    static $connection = null;
    global $dbConfig;

    if ($connection === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $dbConfig['host'],
            $dbConfig['database'],
            $dbConfig['charset']
        );
        try {
            $connection = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $error) {
            error_log('BienesRaices: conexión fallida (' . $error->getCode() . ')');
            http_response_code(503);
            exit('No fue posible conectar con MariaDB. Revisa XAMPP y la configuración local.');
        }
    }
    return $connection;
}
