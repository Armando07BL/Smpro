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
$socioNombre = trim($input['socio'] ?? '');
$cursoNombre = trim($input['curso'] ?? '');
$nivelNombre = trim($input['nivel'] ?? '');

if ($socioNombre === '' || $cursoNombre === '') {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

$cursoBaseNombre = $cursoNombre;
if (strpos($cursoNombre, ' - ') !== false) {
    $partes = explode(' - ', $cursoNombre);
    $nivelNombre = array_pop($partes);
    $cursoBaseNombre = implode(' - ', $partes);
}

try {
    $stmtSocio = $pdo->prepare('SELECT id FROM socios WHERE nombre = :nombre AND activo = 1');
    $stmtSocio->execute([':nombre' => $socioNombre]);
    $socio = $stmtSocio->fetch(PDO::FETCH_ASSOC);
    if (!$socio) {
        echo json_encode(['status' => 'success', 'hay_codigo' => false]);
        exit;
    }

    $stmtCurso = $pdo->prepare('SELECT id FROM cursos WHERE nombre = :nombre');
    $stmtCurso->execute([':nombre' => $cursoBaseNombre]);
    $curso = $stmtCurso->fetch(PDO::FETCH_ASSOC);
    if (!$curso) {
        echo json_encode(['status' => 'success', 'hay_codigo' => false]);
        exit;
    }

    $sql = "SELECT 1 FROM codigos c WHERE c.activo = 1 AND c.id_socio = :id_socio AND c.id_curso = :id_curso AND (c.fecha_expiracion IS NULL OR c.fecha_expiracion > NOW())";
    $params = [
        ':id_socio' => $socio['id'],
        ':id_curso' => $curso['id']
    ];

    if ($nivelNombre !== '') {
        $sql .= " AND EXISTS (SELECT 1 FROM niveles n WHERE n.id = c.id_nivel AND n.nombre = :nivel_nombre)";
        $params[':nivel_nombre'] = $nivelNombre;
    } else {
        $sql .= " AND c.id_nivel IS NULL";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $codigoExiste = (bool) $stmt->fetchColumn();

    echo json_encode(['status' => 'success', 'hay_codigo' => $codigoExiste]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error al verificar el codigo']);
}
