<?php
session_start();

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'u274804667_dbsmpro');
define('DB_USER', 'u274804667_smpro');
define('DB_PASS', '*+8BLZdvIa7');
// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Función para conectar a la BD
function getDB() {
    try {
        $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Verificar autenticación
function estaAutenticado() {
    return isset($_SESSION['admin_id']);
}

function requerirAutenticacion() {
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}
?>