<?php
session_start();

require_once __DIR__ . '/platform.php';

// Configuracion de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'u274804667_dbsmpro');
define('DB_USER', 'u274804667_smpro');
define('DB_PASS', '*+8BLZdvIa7');

date_default_timezone_set('America/Mexico_City');

// Integración Moodle
if (!defined('MOODLE_SITE_URL')) {
    define('MOODLE_SITE_URL', 'https://todoaporta.org');
}
if (!defined('MOODLE_API_TOKEN')) {
    define('MOODLE_API_TOKEN', 'a3640f4e799148b69b7286eca6362283');
}
if (!defined('MOODLE_API_PATH')) {
    define('MOODLE_API_PATH', '/webservice/rest/server.php');
}
if (!defined('MOODLE_COURSE_CATEGORY_ID')) {
    define('MOODLE_COURSE_CATEGORY_ID', 1);
}

if (!defined('DEFAULT_ADMIN_AVATAR')) {
    define('DEFAULT_ADMIN_AVATAR', '/img/default-avatar.svg');
}

// Clave opcional para ejecuciones remotas seguras del runner de automatizaciones
if (!defined('CRON_RUN_KEY')) {
    define('CRON_RUN_KEY', getenv('SMPRO_CRON_KEY') ?: 'smpro-automation-2026');
}

function getDB()
{
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        ensurePlatformTables($pdo);
        return $pdo;
    } catch (PDOException $e) {
        die('Error de conexion: ' . $e->getMessage());
    }
}

function estaAutenticado()
{
    return isset($_SESSION['admin_id']);
}

function requerirAutenticacion()
{
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}

function obtenerAdminActual(PDO $pdo)
{
    if (!estaAutenticado()) {
        return null;
    }

    return getAdminUserWithPermissions($pdo, (int) $_SESSION['admin_id']);
}
?>
