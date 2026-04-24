<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/admin/config.php';

try {
    $pdo = getDB();
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error de conexión a la base de datos']);
    exit;
}

// Obtener datos JSON
$input = json_decode(file_get_contents('php://input'), true);
$codigo = trim($input['codigo'] ?? '');
$cursoNombre = trim($input['curso'] ?? '');

if (empty($codigo) || empty($cursoNombre)) {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

// Buscar el código en la BD
$codigoTieneStripeLink = false;
try {
    $stmtCol = $pdo->query("SHOW COLUMNS FROM codigos LIKE 'stripe_link'");
    if ($stmtCol && $stmtCol->fetch()) {
        $codigoTieneStripeLink = true;
    }
} catch (PDOException $e) {
    // La columna no existe en esta versión de la base de datos
}

$sql = "SELECT c.id, c.codigo, c.id_socio, c.id_curso, c.precio_especial, c.fecha_expiracion,"
     . " s.nombre AS socio_nombre,"
     . " cu.nombre AS curso_nombre,"
     . " sc.precio AS precio_base_socio,"
     . " sc.stripe_link"
     . ($codigoTieneStripeLink ? ", c.stripe_link AS codigo_stripe_link" : "")
     . " FROM codigos c"
     . " JOIN socios s ON c.id_socio = s.id"
     . " JOIN cursos cu ON c.id_curso = cu.id"
     . " JOIN socio_curso sc ON sc.id_socio = c.id_socio AND sc.id_curso = c.id_curso"
     . " WHERE c.codigo = :codigo"
     . " AND c.activo = 1"
     . " AND cu.nombre = :curso_nombre"
     . " AND (c.fecha_expiracion IS NULL OR c.fecha_expiracion > NOW())";

$stmt = $pdo->prepare($sql);
$stmt->execute([':codigo' => $codigo, ':curso_nombre' => $cursoNombre]);
$codigoData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$codigoData) {
    echo json_encode(['status' => 'error', 'message' => 'Código inválido, expirado o no aplica para este curso.']);
    exit;
}

// Determinar el precio final
$precioFinal = $codigoData['precio_especial'] !== null ? $codigoData['precio_especial'] : $codigoData['precio_base_socio'];

// Usar el link del código si existe; si no, caer al link del socio/curso
$stripeLink = $codigoData['codigo_stripe_link'] ?? $codigoData['stripe_link'];

// Respuesta exitosa
echo json_encode([
    'status' => 'success',
    'data' => [
        'socio_nombre' => $codigoData['socio_nombre'],
        'precio' => $precioFinal,
        'stripe_link' => $stripeLink,
        'curso' => $codigoData['curso_nombre']
    ]
]);
?>