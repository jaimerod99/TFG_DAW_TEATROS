<?php
/**
 * Configuración (Local + Azure)
 * - En Azure App Service: se usan variables de entorno (Application settings)
 * - En local: puedes usar valores por defecto
 */

// Entorno (local / azure)
define('APP_ENV', getenv('APP_ENV') ?: 'local');

// --- DB Engine: mysql (local) | sqlserver (azure) ---
define('DB_ENGINE', getenv('DB_ENGINE') ?: (APP_ENV === 'azure' ? 'sqlserver' : 'mysql'));

// --- Credenciales DB (se leen de env si existen) ---
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'red_teatros_regional');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Base URL (evita hardcodear /TFG-DAW-TEATROS/app/ en Azure)
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE_URL', rtrim(getenv('BASE_URL') ?: '/', '/') . '/');

// App
define('APP_NAME', 'Red de Teatros Regional');