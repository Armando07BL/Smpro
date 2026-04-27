<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/admin/config.php';

try {
    $pdo = getDB();
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error de conexion a la base de datos']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$codigo = trim($input['codigo'] ?? '');
$cursoNombre = trim($input['curso'] ?? '');

if ($codigo === '' || $cursoNombre === '') {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

$codigoTieneStripeLink = false;
try {
    $stmtCol = $pdo->query("SHOW COLUMNS FROM codigos LIKE 'stripe_link'");
    $codigoTieneStripeLink = (bool) ($stmtCol && $stmtCol->fetch());
} catch (PDOException $e) {
    $codigoTieneStripeLink = false;
}

$cursoBaseNombre = $cursoNombre;
$nivelNombre = null;
$partesCurso = explode(' - ', $cursoNombre);
if (count($partesCurso) > 1) {
    $nivelNombre = array_pop($partesCurso);
    $cursoBaseNombre = implode(' - ', $partesCurso);
}

$sql = "SELECT c.id, c.codigo, c.id_socio, c.id_curso, c.id_nivel, c.precio_especial, c.fecha_expiracion,"
     . " s.nombre AS socio_nombre,"
     . " cu.nombre AS curso_nombre,"
     . " cu.precio AS precio_curso,"
     . " cu.stripe_link AS stripe_link_curso,"
     . " cn.precio AS precio_nivel,"
     . " cn.stripe_link AS stripe_link_nivel"
     . ($codigoTieneStripeLink ? ", c.stripe_link AS codigo_stripe_link" : "")
     . " FROM codigos c"
     . " JOIN socios s ON c.id_socio = s.id"
     . " JOIN cursos cu ON c.id_curso = cu.id"
     . " LEFT JOIN curso_nivel cn ON cn.id_curso = c.id_curso AND cn.id_nivel = c.id_nivel"
     . " WHERE c.codigo = :codigo"
     . " AND c.activo = 1"
     . " AND cu.nombre = :curso_nombre"
     . " AND (c.fecha_expiracion IS NULL OR c.fecha_expiracion > NOW())";

$params = [
    ':codigo' => $codigo,
    ':curso_nombre' => $cursoBaseNombre
];

if ($nivelNombre !== null) {
    $sql .= " AND EXISTS (SELECT 1 FROM niveles n WHERE n.id = c.id_nivel AND n.nombre = :nivel_nombre)";
    $params[':nivel_nombre'] = $nivelNombre;
} else {
    $sql .= " AND c.id_nivel IS NULL";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$codigoData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$codigoData) {
    echo json_encode(['status' => 'error', 'message' => 'Codigo invalido, expirado o no aplica para este curso.']);
    exit;
}

$precioBase = $codigoData['precio_nivel'] !== null ? $codigoData['precio_nivel'] : $codigoData['precio_curso'];
$precioFinal = $codigoData['precio_especial'] !== null ? $codigoData['precio_especial'] : $precioBase;
$stripeLink = $codigoData['codigo_stripe_link']
    ?? $codigoData['stripe_link_nivel']
    ?? $codigoData['stripe_link_curso'];

echo json_encode([
    'status' => 'success',
    'data' => [
        'socio_nombre' => $codigoData['socio_nombre'],
        'precio' => $precioFinal,
        'stripe_link' => $stripeLink,
        'curso' => $nivelNombre !== null ? $codigoData['curso_nombre'] . ' - ' . $nivelNombre : $codigoData['curso_nombre']
    ]
], JSON_UNESCAPED_UNICODE);
?>
