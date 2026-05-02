<?php
require_once __DIR__ . '/config.php';

requerirAutenticacion();

$pdo = getDB();
$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$id || !in_array($type, ['masterclass', 'course'], true)) {
    http_response_code(400);
    exit('Solicitud inválida.');
}

if ($type === 'masterclass') {
    $registro = fetchMasterclassRegistrationById($pdo, $id);
} else {
    $registro = fetchCourseRegistrationById($pdo, $id);
}

if (!$registro || empty($registro['certificate_file'])) {
    http_response_code(404);
    exit('Certificado no encontrado.');
}

$absolutePath = getCertificateAbsolutePath($registro['certificate_file']);
if (!$absolutePath || !is_file($absolutePath)) {
    http_response_code(404);
    exit('Archivo no disponible.');
}

$ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
$mimeMap = [
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
];
$mimeType = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($absolutePath));
header('Content-Disposition: inline; filename="' . basename($absolutePath) . '"');
readfile($absolutePath);
exit;
