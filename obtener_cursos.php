<?php
/**
 * API para obtener cursos desde la base de datos
 * Funciona con la nueva estructura SQL:
 * - tipos_curso (id, nombre): normal=1, por_nivel=2
 * - niveles (id, nombre): Básico=1, Intermedio=2, Avanzado=3
 * - curso_nivel: precios por nivel
 * - socio_curso: asociaciones de socios a cursos
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/admin/config.php';

$pdo = getDB();

try {
    // Obtener tipos de curso
    $stmtTipos = $pdo->query("SELECT id, nombre FROM tipos_curso WHERE activo = 1");
    $tipos = $stmtTipos->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Buscar IDs de tipos
    $tipoNormalId = array_search('normal', $tipos);
    $tipoPorNivelId = array_search('por_nivel', $tipos);
    
    // Obtener cursos normales (id_tipo = 1)
    $stmtNormales = $pdo->prepare("
        SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.precio, c.stripe_link,
               tc.nombre as tipo
        FROM cursos c
        JOIN tipos_curso tc ON c.id_tipo = tc.id
        WHERE c.id_tipo = ? AND c.activo = 1 
        ORDER BY c.nombre
    ");
    $stmtNormales->execute([$tipoNormalId]);
    $cursosNormales = $stmtNormales->fetchAll(PDO::FETCH_ASSOC);

    // Obtener cursos por nivel (id_tipo = 2)
    $stmtPorNivel = $pdo->prepare("
        SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.precio, c.stripe_link,
               tc.nombre as tipo
        FROM cursos c
        JOIN tipos_curso tc ON c.id_tipo = tc.id
        WHERE c.id_tipo = ? AND c.activo = 1 
        ORDER BY c.nombre
    ");
    $stmtPorNivel->execute([$tipoPorNivelId]);
    $cursosPorNivel = $stmtPorNivel->fetchAll(PDO::FETCH_ASSOC);

    // Obtener precios para cursos normales (desde socio_curso)
    $stmtPrecios = $pdo->query("
        SELECT sc.id_curso, sc.id_socio, s.nombre as socio_nombre, sc.precio, sc.stripe_link
        FROM socio_curso sc
        JOIN socios s ON sc.id_socio = s.id
        WHERE s.activo = 1
    ");
    $preciosNormales = $stmtPrecios->fetchAll(PDO::FETCH_ASSOC);

    // Obtener precios para cursos por nivel (desde curso_nivel)
    $stmtPreciosNivel = $pdo->query("
        SELECT cn.id_curso, n.nombre as nivel, cn.precio, cn.stripe_link
        FROM curso_nivel cn
        JOIN niveles n ON cn.id_nivel = n.id
        ORDER BY cn.id_curso, n.orden
    ");
    $preciosPorNivel = $stmtPreciosNivel->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener socios asociados a cada curso
    $stmtSociosCurso = $pdo->query("
        SELECT DISTINCT sc.id_curso, s.id, s.nombre as socio_nombre
        FROM socio_curso sc
        JOIN socios s ON sc.id_socio = s.id
        WHERE s.activo = 1
        ORDER BY sc.id_curso, s.nombre
    ");
    $sociosCursoData = $stmtSociosCurso->fetchAll(PDO::FETCH_ASSOC);
    
    // Organizar socios por curso
    $sociosCurso = [];
    foreach ($sociosCursoData as $sc) {
        if (!isset($sociosCurso[$sc['id_curso']])) {
            $sociosCurso[$sc['id_curso']] = [];
        }
        $sociosCurso[$sc['id_curso']][] = [
            'id' => $sc['id'],
            'nombre' => $sc['socio_nombre']
        ];
    }
    
    // Organizar precios por nivel por curso
    $preciosPorNivelAgrupados = [];
    foreach ($preciosPorNivel as $p) {
        $preciosPorNivelAgrupados[$p['id_curso']][] = $p;
    }

    // Agregar precios y socios a cursos normales
    foreach ($cursosNormales as &$curso) {
        $cursoId = $curso['id'];
        $curso['socios'] = [];
        
        // Agrupar precios por socio
        foreach ($preciosNormales as $precio) {
            if ($precio['id_curso'] == $cursoId) {
                $curso['socios'][] = [
                    'id' => $precio['id_socio'],
                    'nombre' => $precio['socio_nombre'],
                    'precio' => $precio['precio'],
                    'stripe_link' => $precio['stripe_link']
                ];
            }
        }
        
        // Si hay socios, usar el primer socio por defecto
        if (!empty($curso['socios'])) {
            if ($curso['precio'] === null && isset($curso['socios'][0]['precio'])) {
                $curso['precio'] = $curso['socios'][0]['precio'];
            }
            if (empty($curso['stripe_link']) && !empty($curso['socios'][0]['stripe_link'])) {
                $curso['stripe_link'] = $curso['socios'][0]['stripe_link'];
            }
            $curso['tiene_socio'] = true;
        } else {
            $curso['precio'] = $curso['precio'] !== null ? $curso['precio'] : null;
            $curso['stripe_link'] = $curso['stripe_link'] !== null ? $curso['stripe_link'] : null;
            $curso['tiene_socio'] = false;
        }
    }
    unset($curso);

    // Agregar precios y niveles a cursos por nivel
    foreach ($cursosPorNivel as &$curso) {
        $cursoId = $curso['id'];
        $curso['niveles'] = $preciosPorNivelAgrupados[$cursoId] ?? [];
        $curso['socios'] = $sociosCurso[$cursoId] ?? [];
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