<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/admin/config.php';

try {
    $pdo = getDB();
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error de conexión a la base de datos']);
    exit;
}

try {
    // Obtener socios activos
    $stmt = $pdo->prepare("SELECT id, nombre FROM socios WHERE activo = 1 ORDER BY nombre");
    $stmt->execute();
    $socios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener precios de socio_curso (cursos normales)
    $stmt = $pdo->prepare("SELECT s.nombre AS socio_nombre, cu.nombre AS curso_nombre, sc.precio, sc.stripe_link
        FROM socio_curso sc
        JOIN socios s ON sc.id_socio = s.id
        JOIN cursos cu ON sc.id_curso = cu.id
        WHERE s.activo = 1 AND cu.activo = 1
        ORDER BY s.nombre, cu.nombre");
    $stmt->execute();
    $socioCursos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener precios de cursos por nivel (curso_nivel)
    $stmt = $pdo->prepare("SELECT c.nombre AS curso_nombre, n.nombre AS nivel_nombre, cn.precio, cn.stripe_link
        FROM curso_nivel cn
        JOIN cursos c ON cn.id_curso = c.id
        JOIN niveles n ON cn.id_nivel = n.id
        WHERE c.activo = 1
        ORDER BY c.nombre, n.id");
    $stmt->execute();
    $cursoNivel = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'socios' => $socios,
        'socioCursos' => $socioCursos,
        'cursoNivel' => $cursoNivel
    ]);
    exit;
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'No se pudo obtener la información de socios']);
    exit;
}
