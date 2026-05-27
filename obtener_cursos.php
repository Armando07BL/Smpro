<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/admin/config.php';

$pdo = getDB();

try {
    $stmtTipos = $pdo->query("SELECT id, nombre FROM tipos_curso WHERE activo = 1");
    $tipos = $stmtTipos->fetchAll(PDO::FETCH_KEY_PAIR);

    $tipoNormalId = array_search('normal', $tipos, true);
    $tipoPorNivelId = array_search('por_nivel', $tipos, true);

    $stmtNormales = $pdo->prepare("
        SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.precio, c.stripe_link, c.imagen_archivo, c.imagen_url, tc.nombre AS tipo
        FROM cursos c
        JOIN tipos_curso tc ON c.id_tipo = tc.id
        WHERE c.id_tipo = ? AND c.activo = 1
        ORDER BY c.nombre
    ");
    $stmtNormales->execute([$tipoNormalId]);
    $cursosNormales = $stmtNormales->fetchAll(PDO::FETCH_ASSOC);

    $stmtPorNivel = $pdo->prepare("
        SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.precio, c.stripe_link, c.imagen_archivo, c.imagen_url, tc.nombre AS tipo
        FROM cursos c
        JOIN tipos_curso tc ON c.id_tipo = tc.id
        WHERE c.id_tipo = ? AND c.activo = 1
        ORDER BY c.nombre
    ");
    $stmtPorNivel->execute([$tipoPorNivelId]);
    $cursosPorNivel = $stmtPorNivel->fetchAll(PDO::FETCH_ASSOC);

    $stmtPreciosNivel = $pdo->query("
        SELECT cn.id_curso, cn.id_nivel, n.nombre AS nivel, cn.precio, cn.stripe_link
        FROM curso_nivel cn
        JOIN niveles n ON cn.id_nivel = n.id
        ORDER BY cn.id_curso, n.orden
    ");
    $preciosPorNivel = $stmtPreciosNivel->fetchAll(PDO::FETCH_ASSOC);

    $stmtSociosCurso = $pdo->query("
        SELECT sc.id_curso, s.id, s.nombre
        FROM socio_curso sc
        JOIN socios s ON sc.id_socio = s.id
        WHERE s.activo = 1
        ORDER BY sc.id_curso, s.nombre
    ");
    $sociosCursoData = $stmtSociosCurso->fetchAll(PDO::FETCH_ASSOC);

    $sociosPorCurso = [];
    foreach ($sociosCursoData as $registro) {
        $sociosPorCurso[$registro['id_curso']][] = [
            'id' => $registro['id'],
            'nombre' => $registro['nombre']
        ];
    }

    $nivelesPorCurso = [];
    foreach ($preciosPorNivel as $registro) {
        $nivelesPorCurso[$registro['id_curso']][] = [
            'id_nivel' => (int) $registro['id_nivel'],
            'nivel' => $registro['nivel'],
            'precio' => $registro['precio'],
            'stripe_link' => $registro['stripe_link']
        ];
    }

    // Asegurar que imagen_url sea absoluta para el front-end
    $base = '';
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . $_SERVER['HTTP_HOST'];
    }
    foreach ($cursosNormales as &$curso) {
        if (!empty($curso['imagen_url']) && strpos($curso['imagen_url'], '/') === 0 && $base !== '') {
            $curso['imagen_url'] = $base . $curso['imagen_url'];
        }
        $curso['socios'] = $sociosPorCurso[$curso['id']] ?? [];
        $curso['tiene_socio'] = !empty($curso['socios']);
    }
    unset($curso);

    foreach ($cursosPorNivel as &$curso) {
        if (!empty($curso['imagen_url']) && strpos($curso['imagen_url'], '/') === 0 && $base !== '') {
            $curso['imagen_url'] = $base . $curso['imagen_url'];
        }
        $curso['socios'] = $sociosPorCurso[$curso['id']] ?? [];
        $curso['niveles'] = $nivelesPorCurso[$curso['id']] ?? [];
        $curso['tiene_socio'] = !empty($curso['socios']);
    }
    unset($curso);

    echo json_encode([
        'success' => true,
        'cursos_normales' => $cursosNormales,
        'cursos_por_nivel' => $cursosPorNivel
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
