<?php
/**
 * Configuración general y conexión a la base de datos (PDO).
 * En local usa valores por defecto (XAMPP / Laragon) y en Docker toma variables de entorno.
 */
date_default_timezone_set('America/Lima');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'hotel_aurora');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

define('HOTEL_NOMBRE', 'Hotel Aurora');
define('HOTEL_LEMA', 'Donde cada amanecer es una experiencia');
define('MONEDA', 'S/');

// Ruta base detectada automáticamente (funciona en XAMPP, Laragon, Apache o servidor integrado de PHP)
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$appDir  = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
$baseUrl = ($docRoot !== '' && strpos($appDir, $docRoot) === 0) ? substr($appDir, strlen($docRoot)) : '';
define('BASE_URL', $baseUrl === '/' ? '' : $baseUrl);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die('<h2 style="font-family:sans-serif">No se pudo conectar a la base de datos.</h2>'
              . '<p style="font-family:sans-serif">Verifica el servicio de base de datos, importa tu script SQL y revisa las variables de conexión.</p>');
        }
    }
    return $pdo;
}