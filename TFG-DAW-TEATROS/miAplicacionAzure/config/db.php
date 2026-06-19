<?php
require_once __DIR__ . '/config.php';

/**
 * Conexión PDO:
 * - Local: MySQL (pdo_mysql)
 * - Azure: SQL Server (Azure SQL)
 *
 * Nota: en App Service Linux a veces NO está pdo_sqlsrv disponible.
 * Este archivo intenta:
 *   1) pdo_sqlsrv (sqlsrv:)
 *   2) PDO_ODBC con ODBC Driver 18
 */
function getConexion(): PDO
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (DB_ENGINE === 'mysql') {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            return new PDO($dsn, DB_USER, DB_PASS, $options);
        }

        // --- Azure SQL / SQL Server ---
        $server = DB_HOST;

        // 1) Intento con pdo_sqlsrv (si existe)
        if (in_array('sqlsrv', PDO::getAvailableDrivers(), true)) {
            // Recomendado en Azure SQL: Encrypt y TrustServerCertificate = false
            $dsn = "sqlsrv:Server=tcp:$server,1433;Database=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Fuerza opciones de cifrado en runtime (si el driver las soporta)
            $pdo->exec("SET NOCOUNT ON;");
            return $pdo;
        }

        // 2) Fallback con PDO_ODBC (si existe)
        if (in_array('odbc', PDO::getAvailableDrivers(), true)) {
            // Driver 18 suele estar disponible en App Service Linux modernos
            $dsn = "odbc:Driver={ODBC Driver 18 for SQL Server};Server=tcp:$server,1433;Database=" . DB_NAME . ";Encrypt=yes;TrustServerCertificate=no;";
            return new PDO($dsn, DB_USER, DB_PASS, $options);
        }

        throw new RuntimeException("No hay driver PDO para SQL Server (ni sqlsrv ni odbc). Drivers disponibles: " . implode(',', PDO::getAvailableDrivers()));
    } catch (Throwable $e) {
        error_log("DB ERROR: " . $e->getMessage());
        exit("Error de conexión a la base de datos. Revisa configuración/driver.");
    }
}

$pdo = getConexion();