<?php
/**
 * Production Configuration Loader
 * Reads from .env file for secure configuration
 */

function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remove quotes if present
            if (preg_match('/^(["\'])(.*)\1$/', $value, $matches)) {
                $value = $matches[2];
            }

            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

// Load .env from root directory
$envPath = dirname(dirname(__DIR__)) . '/.env';
loadEnv($envPath);

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'alugsert');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Get allowed origins from environment
$allowedOrigins = getenv('ALLOWED_ORIGINS') ?: '*';
define('ALLOWED_ORIGINS', $allowedOrigins);

// Debug mode
define('DEBUG_MODE', getenv('DEBUG_MODE') === 'true');
?>
