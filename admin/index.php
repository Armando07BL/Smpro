<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'config.php';
require_once __DIR__ . '/site_content.php';
requerirAutenticacion();

$phpmailerFiles = [
    __DIR__ . '/../PHPMailer/src/Exception.php',
    __DIR__ . '/../PHPMailer/src/PHPMailer.php',
    __DIR__ . '/../PHPMailer/src/SMTP.php'
];
foreach ($phpmailerFiles as $file) {
    if (!file_exists($file)) {
        die('Error interno: PHPMailer no encontrado.');
    }
}
require_once $phpmailerFiles[0];
require_once $phpmailerFiles[1];
require_once $phpmailerFiles[2];

$smtpConfig = [
    'host'      => 'smtp.hostinger.com',
    'port'      => 465,
    'username'  => 'smpro@smpro.mx',
    'password'  => 'SmPro_#$01_#',
    'fromEmail' => 'smpro@smpro.mx',
    'fromName'  => 'SmPro'
];

function enviarCorreoPHPMailer($destinatario, $asunto, $cuerpoHTML, $fromEmail, $fromName, $replyTo = null, $smtpConfig) {
    $debugLog = '';

    $attemptSend = function($port, $secure) use ($smtpConfig, $destinatario, $asunto, $cuerpoHTML, $fromEmail, $fromName, $replyTo, &$debugLog) {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $smtpConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpConfig['username'];
        $mail->Password   = $smtpConfig['password'];
        $mail->SMTPSecure = $secure;
        $mail->Port       = $port;
        $mail->CharSet    = 'UTF-8';
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = function($str, $level) use (&$debugLog) {
            $debugLog .= $str;
        };

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($destinatario);
        if ($replyTo) {
            $mail->addReplyTo($replyTo);
        }

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpoHTML;

        $mail->send();
        return true;
    };

    try {
        if (!empty($smtpConfig['port']) && $smtpConfig['port'] == 465) {
            $attemptSend(465, PHPMailer::ENCRYPTION_SMTPS);
        } elseif (!empty($smtpConfig['port'])) {
            $attemptSend($smtpConfig['port'], PHPMailer::ENCRYPTION_SMTPS);
        } else {
            $attemptSend(587, PHPMailer::ENCRYPTION_STARTTLS);
        }
        return ['success' => true, 'debug' => $debugLog];
    } catch (Exception $e) {
        $debugLog .= '[primario] ' . $e->getMessage();
        if (!empty($smtpConfig['port']) && $smtpConfig['port'] == 465) {
            try {
                $attemptSend(587, PHPMailer::ENCRYPTION_STARTTLS);
                return ['success' => true, 'debug' => $debugLog];
            } catch (Exception $e2) {
                $debugLog .= ' [fallback] ' . $e2->getMessage();
                return ['success' => false, 'error' => $e2->getMessage(), 'debug' => $debugLog];
            }
        }
        return ['success' => false, 'error' => $e->getMessage(), 'debug' => $debugLog];
    }
}

function normalizarTipoEvento($tipo) {
    $tipo = strtolower(trim((string)$tipo));
    $permitidos = ['masterclass', 'curso', 'taller', 'webinar', 'evento'];
    return in_array($tipo, $permitidos, true) ? $tipo : 'evento';
}

function inferirTipoEvento($evento, $masterClassConfig = []) {
    $tipo = normalizarTipoEvento($evento['tipo'] ?? '');
    if ($tipo !== 'evento' || !empty($evento['tipo'])) {
        return $tipo;
    }

    $titulo = strtolower(trim((string)($evento['titulo'] ?? '')));
    $masterTitle = strtolower(trim((string)($masterClassConfig['title'] ?? '')));

    if (($masterTitle !== '' && $titulo === $masterTitle) || strpos($titulo, 'master class') !== false) {
        return 'masterclass';
    }
    if (strpos($titulo, 'webinar') !== false) {
        return 'webinar';
    }
    if (strpos($titulo, 'taller') !== false) {
        return 'taller';
    }
    if (strpos($titulo, 'curso') !== false) {
        return 'curso';
    }

    return 'evento';
}

function etiquetaTipoEvento($tipo) {
    switch (normalizarTipoEvento($tipo)) {
        case 'masterclass':
            return 'Master Class';
        case 'curso':
            return 'Curso';
        case 'taller':
            return 'Taller';
        case 'webinar':
            return 'Webinar';
        default:
            return 'Evento';
    }
}

$pdo = getDB();
$adminActual = obtenerAdminActual($pdo);
$puedeGestionarAdmins = adminCan($adminActual, 'manage_admins');
$puedeGestionarConfiguracion = adminCan($adminActual, 'manage_settings');
$puedeEliminarRegistros = adminCan($adminActual, 'delete_records');
$puedeGestionarReportes = adminCan($adminActual, 'manage_reports');
$mensaje = '';
$error = '';

// Manejar carga de precio por nivel
if (isset($_GET['cargar_precio_nivel'])) {
    $cursoId = (int)$_GET['curso'];
    $nivelId = (int)$_GET['nivel'];
    
    $stmt = $pdo->prepare("SELECT precio, stripe_link FROM curso_nivel WHERE id_curso = ? AND id_nivel = ?");
    $stmt->execute([$cursoId, $nivelId]);
    $precio = $stmt->fetch(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'precio' => $precio]);
    exit;
}

// Generar código aleatorio
if (isset($_GET['generar_aleatorio'])) {
    $codigo = generarCodigo();
    header('Content-Type: application/json');
    echo json_encode(['codigo' => $codigo]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['tab'])) {
    $_GET['tab'] = (string) $_POST['tab'];
}

$configPath = __DIR__ . '/../site_config.json';
$masterClassConfig = getMasterClassContent($pdo, $configPath);
$calendarEventsConfig = getSiteEvents($pdo, $configPath);
syncMasterclassSiteEvent($pdo);
reassignCourseRegistrationsWithoutEvent($pdo);
try {
    runAutomations($pdo, $adminActual['id'] ?? null, $smtpConfig);
} catch (Throwable $automationError) {
    error_log('No se pudieron ejecutar automatizaciones: ' . $automationError->getMessage());
}
foreach ($calendarEventsConfig as &$calendarEvent) {
    if (!is_array($calendarEvent)) {
        $calendarEvent = [];
    }
    $calendarEvent['tipo'] = inferirTipoEvento($calendarEvent, $masterClassConfig);
}
unset($calendarEvent);

// Procesar eliminación
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    if (!$puedeEliminarRegistros) {
        $error = 'No tienes permisos para eliminar registros.';
    } else {
        $id = (int)$_GET['eliminar'];
        $stmt = $pdo->prepare("DELETE FROM codigos WHERE id = ?");
        $stmt->execute([$id]);
        $mensaje = 'Código eliminado correctamente.';
    }
}
// Desasociar socio-curso
if (isset($_GET['desasociar_socio']) && isset($_GET['desasociar_curso']) && is_numeric($_GET['desasociar_socio']) && is_numeric($_GET['desasociar_curso'])) {
    if (!$puedeEliminarRegistros) {
        $error = 'No tienes permisos para eliminar registros.';
    } else {
        $id_socio = (int)$_GET['desasociar_socio'];
        $id_curso = (int)$_GET['desasociar_curso'];
        $stmt = $pdo->prepare("DELETE FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
        $stmt->execute([$id_socio, $id_curso]);
        $mensaje = 'Asociación socio-curso eliminada correctamente.';
    }
}
// Eliminar relación socio-curso
if (isset($_GET['eliminar_rel_socio']) && isset($_GET['eliminar_rel_curso']) && is_numeric($_GET['eliminar_rel_socio']) && is_numeric($_GET['eliminar_rel_curso'])) {
    if (!$puedeEliminarRegistros) {
        $error = 'No tienes permisos para eliminar registros.';
    } else {
        $id_socio = (int)$_GET['eliminar_rel_socio'];
        $id_curso = (int)$_GET['eliminar_rel_curso'];
        $stmt = $pdo->prepare("DELETE FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
        $stmt->execute([$id_socio, $id_curso]);
        $mensaje = 'Registro de socio-curso eliminado correctamente.';
    }
}
// Desactivar socio
if (isset($_GET['eliminar_socio']) && is_numeric($_GET['eliminar_socio'])) {
    if (!$puedeEliminarRegistros) {
        $error = 'No tienes permisos para eliminar registros.';
    } else {
        $id = (int)$_GET['eliminar_socio'];
        $stmt = $pdo->prepare("UPDATE socios SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $mensaje = 'Socio desactivado correctamente.';
    }
}
// Eliminar socio por completo, junto con sus precios y códigos relacionados
if (isset($_GET['eliminar_socio_completo']) && is_numeric($_GET['eliminar_socio_completo'])) {
    if (!$puedeEliminarRegistros) {
        $error = 'No tienes permisos para eliminar registros.';
    } else {
        $id = (int)$_GET['eliminar_socio_completo'];
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM codigos WHERE id_socio = ?");
            $stmt->execute([$id]);
            $stmt = $pdo->prepare("DELETE FROM socio_curso WHERE id_socio = ?");
            $stmt->execute([$id]);
            $stmt = $pdo->prepare("DELETE FROM socios WHERE id = ?");
            $stmt->execute([$id]);
            $pdo->commit();
            $mensaje = 'Socio eliminado completamente.';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Error eliminando socio: ' . $e->getMessage();
        }
    }
}
// Obtener lista de códigos con información relacionada
$stmt = $pdo->query("
    SELECT c.*, s.nombre AS socio, cu.nombre AS curso, n.nombre AS nivel_nombre
    FROM codigos c
    JOIN socios s ON c.id_socio = s.id
    JOIN cursos cu ON c.id_curso = cu.id
    LEFT JOIN niveles n ON c.id_nivel = n.id
    ORDER BY c.fecha_creacion DESC
");
$codigos = $stmt->fetchAll();

// Obtener socios y cursos para los selects del formulario
$socios = $pdo->query("SELECT id, nombre FROM socios WHERE activo = 1 ORDER BY nombre")->fetchAll();
$todosSocios = $pdo->query("SELECT id, nombre, activo FROM socios ORDER BY nombre")->fetchAll();

// Obtener tipos de curso para selects
$tiposCurso = $pdo->query("SELECT id, nombre FROM tipos_curso WHERE activo = 1 ORDER BY id")->fetchAll();

// Obtener niveles para cursos por nivel
$niveles = $pdo->query("SELECT id, nombre, orden FROM niveles WHERE activo = 1 ORDER BY orden")->fetchAll();

// Obtener todos los cursos para el selector de eventos
$todosLosCursos = $pdo->query("SELECT id, nombre FROM cursos WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Obtener todos los cursos
// Include precio/link desde socio_curso como fallback para cursos normales
$cursos = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo,
           c.precio, c.stripe_link, c.imagen_archivo, c.imagen_url, tc.nombre as tipo_nombre
    FROM cursos c
    JOIN tipos_curso tc ON c.id_tipo = tc.id
    ORDER BY c.id_tipo, c.nombre
")->fetchAll();

// Obtener cursos normales (id_tipo = 1)
// Include precio/link desde socio_curso como fallback
$cursosNormales = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo,
           c.precio, c.stripe_link, c.imagen_archivo, c.imagen_url
    FROM cursos c
    WHERE c.id_tipo = 1
    ORDER BY c.nombre
")->fetchAll();

// Obtener cursos por nivel (id_tipo = 2)
// Include precio/link desde curso_nivel como fallback
$cursosPorNivel = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo,
           c.precio, c.stripe_link, c.imagen_archivo, c.imagen_url
    FROM cursos c
    WHERE c.id_tipo = 2
    ORDER BY c.nombre
")->fetchAll();

// Obtener precios por nivel para cursos por nivel
$preciosPorNivel = $pdo->query("
    SELECT cn.id_curso, cn.id_nivel, n.nombre as nivel_nombre, cn.precio, cn.stripe_link
    FROM curso_nivel cn
    JOIN niveles n ON cn.id_nivel = n.id
    ORDER BY cn.id_curso, n.orden
")->fetchAll();
// Detectar si la tabla de códigos tiene columna stripe_link
$codigoTieneStripeLink = false;
try {
    $stmtCol = $pdo->query("SHOW COLUMNS FROM codigos LIKE 'stripe_link'");
    if ($stmtCol && $stmtCol->fetch()) {
        $codigoTieneStripeLink = true;
    }
} catch (PDOException $e) {
    // Si no existe la columna, seguimos usando la liga del socio/curso
}
$codigoTieneNivel = false;
try {
    $stmtColNivel = $pdo->query("SHOW COLUMNS FROM codigos LIKE 'id_nivel'");
    if ($stmtColNivel && $stmtColNivel->fetch()) {
        $codigoTieneNivel = true;
    }
} catch (PDOException $e) {
    // Si no existe la columna, no se podran guardar descuentos por nivel
}
// Obtener relaciones socio-curso
$socioCursos = $pdo->query(
    "SELECT sc.id_socio, sc.id_curso, s.nombre AS socio_nombre, cu.nombre AS curso_nombre
    FROM socio_curso sc
    JOIN socios s ON sc.id_socio = s.id
    JOIN cursos cu ON sc.id_curso = cu.id
    ORDER BY s.nombre, cu.nombre"
)->fetchAll();
$cursoPrecioPorSocio = [];
$nivelesPorCursoMap = [];
foreach ($preciosPorNivel as $precioNivel) {
    $nivelesPorCursoMap[$precioNivel['id_curso']][] = [
        'id' => (int)$precioNivel['id_nivel'],
        'nombre' => $precioNivel['nivel_nombre'],
    ];
}

$eventosCorreoManual = [];
$eventosCorreoManualPorTitulo = [];
if (!empty($masterClassConfig['title']) && !empty($masterClassConfig['date']) && !empty($masterClassConfig['time'])) {
    $masterEvent = [
        'titulo' => $masterClassConfig['title'],
        'fecha' => $masterClassConfig['date'],
        'hora' => $masterClassConfig['time'],
        'tipo' => 'masterclass',
        'modalidad' => $masterClassConfig['modalidad'] ?? '',
        'link_zoom' => $masterClassConfig['zoom_link'] ?? '',
        'meeting_id' => $masterClassConfig['meeting_id'] ?? '',
        'meeting_password' => $masterClassConfig['meeting_password'] ?? '',
    ];
    $eventosCorreoManual[] = $masterEvent;
    $eventosCorreoManualPorTitulo[$masterEvent['titulo']] = true;
}
foreach ($calendarEventsConfig as $eventoConfig) {
    $tituloEvento = trim((string)($eventoConfig['titulo'] ?? ''));
    if ($tituloEvento === '' || isset($eventosCorreoManualPorTitulo[$tituloEvento])) {
        continue;
    }
    $eventoEmail = [
        'titulo' => $tituloEvento,
        'fecha' => trim((string)($eventoConfig['fecha'] ?? '')),
        'hora' => trim((string)($eventoConfig['hora'] ?? '')),
        'tipo' => inferirTipoEvento($eventoConfig, $masterClassConfig),
        'modalidad' => trim((string)($eventoConfig['modalidad'] ?? '')),
        'link_zoom' => '',
        'meeting_id' => '',
        'meeting_password' => '',
    ];
    if (!empty($masterClassConfig['title']) && $tituloEvento === $masterClassConfig['title']) {
        $eventoEmail['link_zoom'] = $masterClassConfig['zoom_link'] ?? '';
        $eventoEmail['meeting_id'] = $masterClassConfig['meeting_id'] ?? '';
        $eventoEmail['meeting_password'] = $masterClassConfig['meeting_password'] ?? '';
    }
    $eventosCorreoManual[] = $eventoEmail;
    $eventosCorreoManualPorTitulo[$tituloEvento] = true;
}

$opcionesInscripcionCorreo = [];
$opcionesInscripcionCorreoMap = [];
if (!empty($masterClassConfig['title'])) {
    $opcionesInscripcionCorreo[] = $masterClassConfig['title'];
    $opcionesInscripcionCorreoMap[$masterClassConfig['title']] = true;
}
foreach ($cursos as $cursoOpcion) {
    if (empty($cursoOpcion['nombre']) || isset($opcionesInscripcionCorreoMap[$cursoOpcion['nombre']])) {
        continue;
    }
    $opcionesInscripcionCorreo[] = $cursoOpcion['nombre'];
    $opcionesInscripcionCorreoMap[$cursoOpcion['nombre']] = true;
}
foreach ($eventosCorreoManual as $eventoCorreo) {
    if (empty($eventoCorreo['titulo']) || isset($opcionesInscripcionCorreoMap[$eventoCorreo['titulo']])) {
        continue;
    }
    $opcionesInscripcionCorreo[] = $eventoCorreo['titulo'];
    $opcionesInscripcionCorreoMap[$eventoCorreo['titulo']] = true;
}

// Obtener administradores y roles
$rolesAdmin = $pdo->query("SELECT id, code, nombre FROM admin_roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$administradores = $pdo->query(
    "SELECT ua.id, ua.usuario, ua.correo, ua.nombre, ua.avatar_url, ua.activo, ua.role_id,
            ua.can_manage_admins, ua.can_manage_settings, ua.can_delete_records, ua.can_manage_reports,
            ar.code AS role_code, ar.nombre AS role_nombre
     FROM usuarios_admin ua
     LEFT JOIN admin_roles ar ON ar.id = ua.role_id
     ORDER BY ua.usuario"
)->fetchAll(PDO::FETCH_ASSOC);

$masterclassHistorial = getMasterclassHistorySummary($pdo);
$masterclassRegistrosDetalle = $pdo->query("
    SELECT mr.*, mh.title AS masterclass_title, mh.event_date, mh.event_time
    FROM masterclass_registrations mr
    JOIN masterclass_history mh ON mh.id = mr.masterclass_history_id
    ORDER BY mh.created_at DESC, mr.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$courseRegistrationsDetail = getCourseRegistrationsSummary($pdo);
// Procesar creación/edición (simplificado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'guardar') {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $codigo = trim($_POST['codigo']);
        $id_socio = (int)$_POST['id_socio'];
        $id_curso = (int)$_POST['id_curso'];
        $id_nivel = ($codigoTieneNivel && !empty($_POST['id_nivel_codigo'])) ? (int)$_POST['id_nivel_codigo'] : null;
        $precio_especial = $_POST['precio_especial'] !== '' ? $_POST['precio_especial'] : null;
        $stripe_link_codigo = trim($_POST['stripe_link_codigo'] ?? '');
        $stripe_link_codigo = $stripe_link_codigo !== '' ? $stripe_link_codigo : null;
        $fecha_expiracion = !empty($_POST['fecha_expiracion']) ? $_POST['fecha_expiracion'] : null;
        $activo = isset($_POST['activo']) ? 1 : 0;

        $stmtCursoSeleccionado = $pdo->prepare("
            SELECT c.id, c.id_tipo, tc.nombre AS tipo_nombre
            FROM cursos c
            JOIN tipos_curso tc ON c.id_tipo = tc.id
            WHERE c.id = ?
        ");
        $stmtCursoSeleccionado->execute([$id_curso]);
        $cursoSeleccionado = $stmtCursoSeleccionado->fetch(PDO::FETCH_ASSOC);
        $esCursoPorNivel = $cursoSeleccionado && (($cursoSeleccionado['tipo_nombre'] ?? '') === 'por_nivel' || (int)($cursoSeleccionado['id_tipo'] ?? 0) === 2);

        if (!$cursoSeleccionado) {
            $error = 'Selecciona un curso valido.';
        } elseif ($esCursoPorNivel && !$codigoTieneNivel) {
            $error = 'La tabla de codigos aun no tiene el campo de nivel. Actualiza la estructura para usar descuentos por nivel.';
        } elseif ($esCursoPorNivel && !$id_nivel) {
            $error = 'Selecciona el nivel al que aplicara el descuento.';
        } elseif (!$esCursoPorNivel) {
            $id_nivel = null;
        }

        // Asegurarse de que exista el precio y link fijo del socio para ese curso
        $stmtValidacion = $pdo->prepare("SELECT 1 FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
        $stmtValidacion->execute([$id_socio, $id_curso]);
        if ($error === '' && $esCursoPorNivel) {
            $stmtNivelValido = $pdo->prepare("SELECT 1 FROM curso_nivel WHERE id_curso = ? AND id_nivel = ?");
            $stmtNivelValido->execute([$id_curso, $id_nivel]);
            if (!$stmtNivelValido->fetch()) {
                $error = 'Ese curso no tiene configurado el nivel seleccionado.';
            }
        }
        if ($error === '' && !$stmtValidacion->fetch()) {
            $error = 'Antes de crear el código debes asignar un precio y link de Stripe fijo para ese socio y curso en Socios y Precios.';
        } elseif ($error === '') {
            try {
                if ($id) {
                    $campos = [
                        'codigo = ?',
                        'id_socio = ?',
                        'id_curso = ?',
                        'precio_especial = ?',
                        'fecha_expiracion = ?',
                        'activo = ?',
                    ];
                    $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo];
                    if ($codigoTieneNivel) {
                        $campos[] = 'id_nivel = ?';
                        $params[] = $id_nivel;
                    }
                    if ($codigoTieneStripeLink) {
                        $campos[] = 'stripe_link = ?';
                        $params[] = $stripe_link_codigo;
                    }
                    $params[] = $id;
                    $sql = "UPDATE codigos SET " . implode(', ', $campos) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $mensaje = 'Código actualizado.';
                } else {
                    $columnas = ['codigo', 'id_socio', 'id_curso', 'precio_especial', 'fecha_expiracion', 'activo'];
                    $placeholders = ['?', '?', '?', '?', '?', '?'];
                    $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo];
                    if ($codigoTieneNivel) {
                        $columnas[] = 'id_nivel';
                        $placeholders[] = '?';
                        $params[] = $id_nivel;
                    }
                    if ($codigoTieneStripeLink) {
                        $columnas[] = 'stripe_link';
                        $placeholders[] = '?';
                        $params[] = $stripe_link_codigo;
                    }
                    $sql = "INSERT INTO codigos (" . implode(', ', $columnas) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $mensaje = 'Código creado.';
                }
                // Refrescar lista manteniendo pestaña
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=codigos');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_socio') {
        $id = !empty($_POST['socioId']) ? (int)$_POST['socioId'] : null;
        $nombre = trim($_POST['nombre'] ?? '');
        $activo = isset($_POST['activo_socio']) ? 1 : 0;

        if (!$nombre) {
            $error = 'Ingresa el nombre del socio.';
        } elseif ($error === '') {
            try {
                if ($id) {
                    $sql = "UPDATE socios SET nombre = ?, activo = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $activo, $id]);
                    $mensaje = 'Socio actualizado.';
                } else {
                    $sql = "INSERT INTO socios (nombre, activo) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $activo]);
                    $mensaje = 'Socio creado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=socios');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_socio_curso') {
        $original_socio_id = !empty($_POST['socioCursoOriginalSocioId']) ? (int)$_POST['socioCursoOriginalSocioId'] : null;
        $original_curso_id = !empty($_POST['socioCursoOriginalCursoId']) ? (int)$_POST['socioCursoOriginalCursoId'] : null;
        $id_socio = (int)$_POST['id_socio_rel'];
        $id_curso = (int)$_POST['id_curso_rel'];

        if (!$id_socio || !$id_curso) {
            $error = 'Selecciona un socio y un curso.';
        } elseif ($error === '') {
            try {
                if ($original_socio_id && $original_curso_id) {
                    $sql = "UPDATE socio_curso SET id_socio = ?, id_curso = ? WHERE id_socio = ? AND id_curso = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso, $original_socio_id, $original_curso_id]);
                    $mensaje = 'Relacion socio-curso actualizada.';
                } else {
                    $sql = "INSERT INTO socio_curso (id_socio, id_curso) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso]);
                    $mensaje = 'Relacion socio-curso agregada.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=precios');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_masterclass') {
        if (!$puedeGestionarConfiguracion) {
            $error = 'No tienes permisos para modificar la configuracion del sistema.';
        }

        $masterClassTitle = trim($_POST['masterClassTitle'] ?? '');
        $masterClassDescription = trim($_POST['masterClassDescription'] ?? '');
        $masterClassDate = trim($_POST['masterClassDate'] ?? '');
        $masterClassTime = trim($_POST['masterClassTime'] ?? '');
        $masterClassDuration = trim($_POST['masterClassDuration'] ?? '');
        $masterClassModalidad = trim($_POST['masterClassModalidad'] ?? '');
        $masterClassZoomLink = trim($_POST['masterClassZoomLink'] ?? '');
        $masterClassMeetingId = trim($_POST['masterClassMeetingId'] ?? '');
        $masterClassMeetingPassword = trim($_POST['masterClassMeetingPassword'] ?? '');

        if ($error === '' && (!$masterClassTitle || !$masterClassDate || !$masterClassTime)) {
            $error = 'Ingresa título, fecha y hora de la Master Class.';
        } elseif ($error === '') {
            try {
                $masterPayload = [
                    'title' => $masterClassTitle,
                    'description' => $masterClassDescription,
                    'date' => $masterClassDate,
                    'time' => $masterClassTime,
                    'duration' => $masterClassDuration,
                    'modalidad' => $masterClassModalidad,
                    'zoom_link' => $masterClassZoomLink,
                    'meeting_id' => $masterClassMeetingId,
                    'meeting_password' => $masterClassMeetingPassword,
                ];
                saveMasterClassContent($pdo, $masterPayload);
                ensureMasterclassHistorySnapshot($pdo, $masterPayload, $adminActual['id'] ?? null);
                syncMasterclassSiteEvent($pdo);
                runAutomations($pdo, $adminActual['id'] ?? null, $smtpConfig);
                exportSiteContentToJson($pdo, $configPath);
                header('Location: index.php?msg=' . urlencode('Configuración guardada correctamente.') . '&tab=config');
                exit;
            } catch (Throwable $e) {
                $error = 'No se pudo guardar la configuración. ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_eventos') {
        if (!$puedeGestionarConfiguracion) {
            $error = 'No tienes permisos para modificar eventos.';
        }

        $calendarEventsJson = trim($_POST['calendarEventsJson'] ?? '');
        $calendarEvents = [];

        if ($calendarEventsJson !== '') {
            $calendarEvents = json_decode($calendarEventsJson, true);
            if (!is_array($calendarEvents)) {
                $calendarEvents = null;
            }
        }

        if ($error === '' && $calendarEvents === null) {
            $error = 'Los eventos del calendario no tienen un formato valido.';
        } elseif ($error === '') {
            $calendarEvents = array_values(array_filter(array_map(function ($evento) use ($masterClassConfig) {
                if (!is_array($evento)) {
                    return null;
                }
                $fecha = trim((string)($evento['fecha'] ?? ''));
                $hora = trim((string)($evento['hora'] ?? ''));
                $titulo = trim((string)($evento['titulo'] ?? ''));
                if ($fecha === '' || $hora === '' || $titulo === '') {
                    return null;
                }
                return [
                    'tipo' => inferirTipoEvento($evento, $masterClassConfig),
                    'fecha' => $fecha,
                    'hora' => $hora,
                    'titulo' => $titulo,
                    'modalidad' => trim((string)($evento['modalidad'] ?? '')),
                    'curso_id' => !empty($evento['curso_id']) ? (int) $evento['curso_id'] : null,
                    'nivel_id' => !empty($evento['nivel_id']) ? (int) $evento['nivel_id'] : null,
                    'link_zoom' => trim((string)($evento['link_zoom'] ?? '')),
                    'meeting_id' => trim((string)($evento['meeting_id'] ?? '')),
                    'meeting_password' => trim((string)($evento['meeting_password'] ?? '')),
                    'duracion_total' => trim((string)($evento['duracion_total'] ?? '')),
                    'numero_secciones' => trim((string)($evento['numero_secciones'] ?? '')),
                    'horas_por_seccion' => trim((string)($evento['horas_por_seccion'] ?? '')),
                    'distribucion_fechas' => trim((string)($evento['distribucion_fechas'] ?? '')),
                    'internal_notes' => trim((string)($evento['internal_notes'] ?? '')),
                ];
            }, $calendarEvents), static function ($evento) {
                return $evento !== null;
            }));

            try {
                replaceSiteEvents($pdo, $calendarEvents);
                syncMasterclassSiteEvent($pdo);
                foreach ($calendarEvents as $calendarEvent) {
                    if (($calendarEvent['tipo'] ?? '') === 'curso' && !empty($calendarEvent['curso_id'])) {
                        assignPendingCourseRegistrations(
                            $pdo,
                            (int) $calendarEvent['curso_id'],
                            !empty($calendarEvent['nivel_id']) ? (int) $calendarEvent['nivel_id'] : null
                        );
                    }
                }
                reassignCourseRegistrationsWithoutEvent($pdo);
                runAutomations($pdo, $adminActual['id'] ?? null, $smtpConfig);
                exportSiteContentToJson($pdo, $configPath);
                header('Location: index.php?msg=' . urlencode('Eventos del calendario guardados correctamente.') . '&tab=config');
                exit;
            } catch (Throwable $e) {
                $error = 'No se pudo guardar la configuracion de eventos. ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'enviar_correo_manual') {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $tipo_inscripcion = trim($_POST['tipo_inscripcion'] ?? '');
        $nivel_ofimatica = trim($_POST['nivel_ofimatica'] ?? '');
        $fecha_curso = trim($_POST['fecha_curso'] ?? '');
        $hora_curso = trim($_POST['hora_curso'] ?? '');
        $link_zoom = trim($_POST['link_zoom'] ?? '');
        $meeting_id = trim($_POST['meeting_id'] ?? '');
        $meeting_password = trim($_POST['meeting_password'] ?? '');
        $duracion_total = trim($_POST['duracion_total'] ?? '');
        $numero_secciones = trim($_POST['numero_secciones'] ?? '');
        $horas_por_seccion = trim($_POST['horas_por_seccion'] ?? '');

        if (!$nombre || !$correo || !$tipo_inscripcion || !$fecha_curso || !$hora_curso || !$link_zoom) {
            $error = 'Completa todos los campos obligatorios del envío de correos.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Correo electrónico inválido.';
        } elseif ($error === '') {
            $asunto = '¡Registro Confirmado! ' . $tipo_inscripcion . ' - SmPro';
            $mensajeCorreo = generarMensajeCorreo(
                $nombre,
                $tipo_inscripcion,
                $fecha_curso,
                $hora_curso,
                $duracion_total,
                $numero_secciones,
                $horas_por_seccion,
                $link_zoom,
                $meeting_id,
                $meeting_password,
                $tipo_inscripcion,
                $nivel_ofimatica
            );
            $result = enviarCorreoPHPMailer(
                $correo,
                $asunto,
                $mensajeCorreo,
                $smtpConfig['fromEmail'],
                $smtpConfig['fromName'],
                'contacto@smpro.mx',
                $smtpConfig
            );

            if ($result['success']) {
                $mensaje = "¡Correo enviado exitosamente a $correo!";
            } else {
                $error = 'Error al enviar el correo. ' . ($result['error'] ?? 'Verifica la configuración del servidor.');
                if (!empty($result['debug'])) {
                    $error .= ' Debug: ' . strip_tags($result['debug']);
                }
            }
        }
    } elseif ($_POST['accion'] === 'guardar_curso') {
        $id = !empty($_POST['cursoId']) ? (int)$_POST['cursoId'] : null;
        $nombre = trim($_POST['curso_nombre'] ?? '');
        $descripcion = trim($_POST['curso_descripcion'] ?? '');
        $id_tipo = (int)($_POST['curso_tipo'] ?? 1); // 1=normal, 2=por_nivel
        $icono = trim($_POST['curso_icono'] ?? '');
        $curso_precio = $_POST['curso_precio'] !== '' ? $_POST['curso_precio'] : null;
        $curso_stripe_link = trim($_POST['curso_stripe_link'] ?? '');
        $curso_stripe_link = $curso_stripe_link !== '' ? $curso_stripe_link : null;
        $activo = isset($_POST['curso_activo']) ? 1 : 0;

        if (!$nombre) {
            $error = 'Ingresa el nombre del curso.';
        } elseif ($error === '') {
            try {
                $imagen_archivo = null;
                $imagen_url = null;

                // Procesar imagen si se subió una
                if (!empty($_FILES['curso_imagen']) && $_FILES['curso_imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $imageResult = storeCoursImage($_FILES['curso_imagen']);
                    if (!$imageResult['success']) {
                        $error = $imageResult['error'];
                    } else {
                        $imagen_archivo = $imageResult['filename'];
                        $imagen_url = $imageResult['url'];
                    }
                } elseif (!empty($_POST['curso_imagen_actual'])) {
                    // Mantener la imagen actual si no se subió una nueva
                    // Se obtiene de la BD en la siguiente consulta
                    $stmt = $pdo->prepare("SELECT imagen_archivo, imagen_url FROM cursos WHERE id = ? LIMIT 1");
                    $stmt->execute([$id]);
                    $cursoActual = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($cursoActual) {
                        $imagen_archivo = $cursoActual['imagen_archivo'];
                        $imagen_url = $cursoActual['imagen_url'];
                    }
                }

                if ($error === '') {
                    if ($id) {
                        // Actualizar
                        if ($imagen_archivo !== null) {
                            $sql = "UPDATE cursos SET nombre = ?, descripcion = ?, id_tipo = ?, icono = ?, activo = ?, precio = ?, stripe_link = ?, imagen_archivo = ?, imagen_url = ? WHERE id = ?";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$nombre, $descripcion, $id_tipo, $icono, $activo, $curso_precio, $curso_stripe_link, $imagen_archivo, $imagen_url, $id]);
                        } else {
                            $sql = "UPDATE cursos SET nombre = ?, descripcion = ?, id_tipo = ?, icono = ?, activo = ?, precio = ?, stripe_link = ? WHERE id = ?";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$nombre, $descripcion, $id_tipo, $icono, $activo, $curso_precio, $curso_stripe_link, $id]);
                        }
                        $mensaje = 'Curso actualizado.';
                    } else {
                        // Crear
                        $sql = "INSERT INTO cursos (nombre, descripcion, id_tipo, icono, activo, precio, stripe_link, imagen_archivo, imagen_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$nombre, $descripcion, $id_tipo, $icono, $activo, $curso_precio, $curso_stripe_link, $imagen_archivo, $imagen_url]);
                        $id = $pdo->lastInsertId();
                        $mensaje = 'Curso creado.';
                    }

                    // Sincronizar con Moodle
                    if (defined('MOODLE_API_TOKEN') && MOODLE_API_TOKEN !== '') {
                        if ($id_tipo == 2) {
                            // Curso por nivel - crear múltiples cursos en Moodle
                            $syncResult = syncCourseByLevelToMoodle($pdo, $id);
                            if (!$syncResult['success']) {
                                $mensaje .= ' [Moodle Niveles: ' . htmlspecialchars($syncResult['error']) . ']';
                            } else {
                                $moodleData = $syncResult['data']['moodle_courses'] ?? [];
                                $mensaje .= ' [Moodle: Creados ' . count($moodleData) . ' cursos por nivel]';
                            }
                        } else {
                            // Curso normal - crear un curso en Moodle
                            $syncResult = syncCourseToMoodle($pdo, $id);
                            if (!$syncResult['success']) {
                                $mensaje .= ' [Moodle: ' . htmlspecialchars($syncResult['error']) . ']';
                            }
                        }
                    }

                    header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=cursos');
                    exit;
                }
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'eliminar_curso' && !empty($_POST['cursoId'])) {
        if (!$puedeEliminarRegistros) {
            $error = 'No tienes permisos para eliminar cursos.';
        } else {
            $id = (int)$_POST['cursoId'];
            try {
                $stmtCheck = $pdo->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM socio_curso WHERE id_curso = ?) +
                        (SELECT COUNT(*) FROM curso_nivel WHERE id_curso = ?) +
                        (SELECT COUNT(*) FROM codigos WHERE id_curso = ?) +
                        (SELECT COUNT(*) FROM site_events WHERE course_id = ?) +
                        (SELECT COUNT(*) FROM course_registrations WHERE course_id = ?) AS total_relaciones
                ");
                $stmtCheck->execute([$id, $id, $id, $id, $id]);
                $countRelaciones = (int) $stmtCheck->fetchColumn();
                
                if ($countRelaciones > 0) {
                    $sql = "UPDATE cursos SET activo = 0 WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id]);
                    $mensaje = 'Curso desactivado porque tiene relaciones activas.';
                } else {
                    $sql = "DELETE FROM cursos WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id]);
                    $mensaje = 'Curso eliminado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=cursos');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_precio_nivel') {
        $id_curso = (int)$_POST['id_curso_nivel'];
        $id_nivel = (int)$_POST['id_nivel'];
        $precio = $_POST['precio_nivel'];
        $stripe_link = trim($_POST['stripe_link_nivel'] ?? '');
        $original = $_POST['cursoNivelOriginal'] ?? '';

        if (!$id_curso || !$id_nivel || !$precio || !$stripe_link) {
            $error = 'Completa todos los campos para el precio del nivel.';
        } elseif ($error === '') {
            try {
                if ($original) {
                    // Actualizar precio existente
                    $sql = "UPDATE curso_nivel SET precio = ?, stripe_link = ? WHERE id_curso = ? AND id_nivel = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$precio, $stripe_link, $id_curso, $id_nivel]);
                    $mensaje = 'Precio del nivel actualizado.';
                } else {
                    // Insertar nuevo precio
                    $sql = "INSERT INTO curso_nivel (id_curso, id_nivel, precio, stripe_link) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_curso, $id_nivel, $precio, $stripe_link]);
                    $mensaje = 'Precio del nivel guardado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=cursos');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'asociar_socio_curso') {
        $id_socio = (int)($_POST['asociar_id_socio'] ?? 0);
        $id_curso = (int)($_POST['asociar_id_curso'] ?? 0);

        if (!$id_socio || !$id_curso) {
            $error = 'Selecciona socio y curso.';
        } else {
            try {
                // Verificar si ya existe la asociación
                $stmtCheck = $pdo->prepare("SELECT 1 FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
                $stmtCheck->execute([$id_socio, $id_curso]);
                if ($stmtCheck->fetch()) {
                    $error = 'Esta asociación ya existe. Configura el precio y link en la pestaña "Socios y Precios".';
                } else {
                    // Crear asociación con precio y link por defecto
                    $sql = "INSERT INTO socio_curso (id_socio, id_curso) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso]);
                    $mensaje = 'Socio asociado al curso. Ahora configura el precio y link en la pestaña "Socios y Precios".';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=socios');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_admin') {
        if (!$puedeGestionarAdmins) {
            $error = 'No tienes permisos para administrar otros usuarios.';
        }

        $id = !empty($_POST['adminId']) ? (int)$_POST['adminId'] : null;
        $usuario = trim($_POST['admin_usuario'] ?? '');
        $correo = trim($_POST['admin_correo'] ?? '');
        $nombre = trim($_POST['admin_nombre'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $confirmPassword = $_POST['admin_confirm_password'] ?? '';
        $usarPasswordAleatorio = isset($_POST['generar_password']);
        $activo = isset($_POST['admin_activo']) ? 1 : 0;
        $avatarUrl = null;
        $roleIds = $pdo->query("SELECT code, id FROM admin_roles")->fetchAll(PDO::FETCH_KEY_PAIR);
        $principalRoleId = isset($roleIds['principal']) ? (int) $roleIds['principal'] : null;
        $secundarioRoleId = isset($roleIds['secundario']) ? (int) $roleIds['secundario'] : null;

        if ($error === '' && !$usuario) {
            $error = 'Ingresa usuario.';
        } elseif ($error === '' && !$correo) {
            $error = 'Ingresa correo electrónico.';
        } elseif ($error === '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Correo electrónico inválido.';
        } elseif ($error === '' && !$nombre) {
            $error = 'Ingresa el nombre del administrador.';
        } elseif ($error === '' && !$id && !$password && !$usarPasswordAleatorio) {
            $error = 'Ingresa contraseña o selecciona generar contraseña aleatoria.';
        } elseif ($error === '' && $password !== '' && $password !== $confirmPassword) {
            $error = 'Las contraseñas no coinciden.';
        } elseif ($error === '') {
            try {
                if (!empty($_FILES['admin_avatar']) && $_FILES['admin_avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $avatarUrl = storeAdminAvatar($_FILES['admin_avatar']);
                }

                $stmt = $pdo->prepare("SELECT id FROM usuarios_admin WHERE (usuario = ? OR correo = ?) AND id <> ? LIMIT 1");
                $stmt->execute([$usuario, $correo, $id ?: 0]);
                if ($stmt->fetch()) {
                    $error = 'El usuario o correo ya existe en otro administrador.';
                }
            } catch (Throwable $e) {
                $error = 'Error al procesar el avatar: ' . $e->getMessage();
            }
        }

        if ($error === '') {
            try {
                $esPrincipal = $id === 1;
                $roleId = $esPrincipal ? $principalRoleId : $secundarioRoleId;
                $activo = $esPrincipal ? 1 : $activo;
                $canManageAdmins = $esPrincipal ? 1 : 0;
                $canManageSettings = $esPrincipal ? 1 : 0;
                $canDeleteRecords = $esPrincipal ? 1 : 0;
                $canManageReports = $esPrincipal ? 1 : 0;
                $passwordHash = null;

                if ($usarPasswordAleatorio && !$id) {
                    $password = generateRandomPassword(12);
                    $confirmPassword = $password;
                }

                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                }

                if ($id) {
                    $updates = [
                        'usuario' => $usuario,
                        'correo' => $correo,
                        'nombre' => $nombre,
                        'role_id' => $roleId,
                        'activo' => $activo,
                        'can_manage_admins' => $canManageAdmins,
                        'can_manage_settings' => $canManageSettings,
                        'can_delete_records' => $canDeleteRecords,
                        'can_manage_reports' => $canManageReports,
                    ];
                    if ($avatarUrl !== null) {
                        $updates['avatar_url'] = $avatarUrl;
                    }
                    if ($passwordHash !== null) {
                        $updates['password_hash'] = $passwordHash;
                    }
                    $setParts = [];
                    $params = [];
                    foreach ($updates as $column => $value) {
                        $setParts[] = "$column = ?";
                        $params[] = $value;
                    }
                    $params[] = $id;
                    $sql = 'UPDATE usuarios_admin SET ' . implode(', ', $setParts) . ' WHERE id = ?';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $mensaje = 'Administrador actualizado.';
                } else {
                    $passwordHash = $passwordHash ?? password_hash(generateRandomPassword(12), PASSWORD_DEFAULT);
                    $sql = "INSERT INTO usuarios_admin (
                                usuario, correo, nombre, password_hash, avatar_url, role_id, activo,
                                can_manage_admins, can_manage_settings, can_delete_records, can_manage_reports
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $usuario,
                        $correo,
                        $nombre,
                        $passwordHash,
                        $avatarUrl,
                        $secundarioRoleId,
                        $activo,
                        0,
                        0,
                        0,
                        0,
                    ]);
                    $adminId = $pdo->lastInsertId();

                    $resetToken = createAdminResetToken($pdo, $adminId);
                    $resetLink = sprintf('%s/admin/reset_password.php?token=%s', rtrim((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'], '/'), urlencode($resetToken));
                    $emailHtml = buildAdminPasswordResetEmailHtml([
                        'nombre' => $nombre,
                        'usuario' => $usuario,
                        'correo' => $correo,
                    ], $resetLink);
                    sendPlatformMail($correo, 'Bienvenido al panel de SmPro - Establece tu contraseña', $emailHtml, null, [], getDefaultSmtpConfig());

                    $mensaje = 'Administrador creado y correo de acceso enviado.';
                }

                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=admin');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            } catch (Throwable $e) {
                $error = 'Error al crear el administrador: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_perfil') {
        $usuario = trim($_POST['admin_usuario'] ?? '');
        $correo = trim($_POST['admin_correo'] ?? '');
        $nombre = trim($_POST['admin_nombre'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $confirmPassword = $_POST['admin_confirm_password'] ?? '';
        $avatarUrl = null;
        $sensitiveChanged = false;

        if (!$usuario || !$correo || !$nombre) {
            $error = 'Completa todos los campos requeridos.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo electrónico no es válido.';
        } elseif ($password !== '' && $password !== $confirmPassword) {
            $error = 'Las contraseñas no coinciden.';
        } elseif ($error === '') {
            try {
                if (!empty($_FILES['admin_avatar']) && $_FILES['admin_avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $avatarUrl = storeAdminAvatar($_FILES['admin_avatar']);
                }

                $stmt = $pdo->prepare("SELECT id FROM usuarios_admin WHERE (usuario = ? OR correo = ?) AND id <> ? LIMIT 1");
                $stmt->execute([$usuario, $correo, $adminActual['id']]);
                if ($stmt->fetch()) {
                    $error = 'El usuario o correo ya existe en otro administrador.';
                }
            } catch (Throwable $e) {
                $error = 'Error al procesar el avatar: ' . $e->getMessage();
            }
        }

        if ($error === '') {
            try {
                $passwordHash = null;
                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                }

                $updates = [
                    'usuario' => $usuario,
                    'correo' => $correo,
                    'nombre' => $nombre,
                ];
                if ($avatarUrl !== null) {
                    $updates['avatar_url'] = $avatarUrl;
                }
                if ($passwordHash !== null) {
                    $updates['password_hash'] = $passwordHash;
                }

                $setParts = [];
                $params = [];
                foreach ($updates as $column => $value) {
                    $setParts[] = "$column = ?";
                    $params[] = $value;
                }
                $params[] = $adminActual['id'];

                $sql = 'UPDATE usuarios_admin SET ' . implode(', ', $setParts) . ' WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                if ($usuario !== ($adminActual['usuario'] ?? '')) {
                    $sensitiveChanged = true;
                }
                if ($correo !== ($adminActual['correo'] ?? '')) {
                    $sensitiveChanged = true;
                }
                if ($password !== '') {
                    $sensitiveChanged = true;
                }
                if ($avatarUrl !== null) {
                    $sensitiveChanged = true;
                }

                if ($sensitiveChanged) {
                    $token = createAdminSecurityAlertToken($pdo, $adminActual['id']);
                    $alertLink = sprintf('%s/admin/security_alert.php?token=%s', rtrim((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'], '/'), urlencode($token));
                    $emailHtml = buildAdminProfileAlertEmailHtml([
                        'nombre' => $nombre,
                        'usuario' => $usuario,
                        'correo' => $correo,
                    ], $alertLink);

                    $recipients = [$correo];
                    $oldCorreo = $adminActual['correo'] ?? '';
                    if ($oldCorreo && $oldCorreo !== $correo) {
                        $recipients[] = $oldCorreo;
                    }
                    foreach (array_unique($recipients) as $recipient) {
                        sendPlatformMail($recipient, 'Alerta de seguridad en tu cuenta de administrador', $emailHtml, null, [], getDefaultSmtpConfig());
                    }
                }

                $mensaje = 'Perfil actualizado correctamente.';
                if ($sensitiveChanged) {
                    $mensaje .= ' Se ha enviado una alerta de seguridad a tu correo.';
                }
                if ($adminActual['id']) {
                    $_SESSION['admin_nombre'] = $nombre;
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=perfil');
                exit;
            } catch (Throwable $e) {
                $error = 'Error al actualizar el perfil: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'send_test_email') {
        if (!$puedeGestionarConfiguracion) {
            $error = 'No tienes permisos para ejecutar pruebas SMTP.';
        }

        $testEmail = trim($_POST['test_email'] ?? '');
        $testName = trim($_POST['test_name'] ?? '') ?: 'SmPro';

        if ($error === '' && $testEmail === '') {
            $error = 'Ingresa un correo de prueba.';
        } elseif ($error === '' && !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo de prueba no es válido.';
        }

        if ($error === '') {
            try {
                $html = buildBaseEmailLayout(
                    'Prueba SMTP SmPro',
                    'Verificación de configuración SMTP',
                    "<p>Hola <strong>" . htmlspecialchars($testName) . "</strong>,</p><p>Este correo se envía como prueba de configuración SMTP del panel de SmPro.</p>"
                );
                $result = sendPlatformMail($testEmail, 'Prueba SMTP SmPro', $html, null, [], $smtpConfig);
                if (!empty($result['success'])) {
                    $mensaje = 'Correo de prueba enviado correctamente a ' . $testEmail . '.';
                    header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=config');
                    exit;
                }
                $error = 'No se pudo enviar el correo de prueba: ' . ($result['error'] ?? 'Error desconocido');
            } catch (Throwable $e) {
                $error = 'Error al enviar prueba SMTP: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'run_automation_now') {
        if (!$puedeGestionarConfiguracion) {
            $error = 'No tienes permisos para ejecutar automatizaciones.';
        }

        if ($error === '') {
            try {
                $result = runAutomations($pdo, $adminActual['id'] ?? null, $smtpConfig);
                $confirmationsSent = (int) ($result['confirmations']['sent'] ?? 0);
                $remindersQueued = (int) ($result['reminders']['queued'] ?? 0);
                $mensaje = sprintf(
                    'Automatizaciones ejecutadas. Correos enviados: %d. Recordatorios en cola: %d.',
                    $confirmationsSent,
                    $remindersQueued
                );
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=config');
                exit;
            } catch (Throwable $e) {
                $error = 'Error al ejecutar automatizaciones: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'toggle_admin_activo' && !empty($_POST['adminId'])) {
        if (!$puedeGestionarAdmins) {
            $error = 'No tienes permisos para administrar otros usuarios.';
        }

        $id = (int)$_POST['adminId'];
        $nuevoActivo = isset($_POST['nuevo_activo']) ? (int) $_POST['nuevo_activo'] : 0;
        $nuevoActivo = $nuevoActivo === 1 ? 1 : 0;
        if ($error === '' && $id === 1) {
            $error = 'El administrador principal debe permanecer activo.';
        } elseif ($error === '') {
            try {
                $sql = "UPDATE usuarios_admin SET activo = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nuevoActivo, $id]);
                $mensaje = $nuevoActivo ? 'Administrador activado.' : 'Administrador desactivado.';
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=admin');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'eliminar_admin' && !empty($_POST['adminId'])) {
        if (!$puedeGestionarAdmins) {
            $error = 'No tienes permisos para administrar otros usuarios.';
        }

        $id = (int)$_POST['adminId'];
        if ($error === '' && $id == 1) {
            $error = 'No se puede eliminar el administrador principal.';
        } elseif ($error === '') {
            try {
                $sql = "DELETE FROM usuarios_admin WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id]);
                $mensaje = 'Administrador eliminado.';
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=admin');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'toggle_masterclass_attendance' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $nuevoValor = !empty($_POST['nuevo_valor']) ? 1 : 0;
        $stmt = $pdo->prepare("
            UPDATE masterclass_registrations
            SET attended = ?, attendance_marked_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END
            WHERE id = ?
        ");
        $stmt->execute([$nuevoValor, $nuevoValor, $registrationId]);
        header('Location: index.php?msg=' . urlencode('Asistencia de masterclass actualizada.') . '&tab=registros');
        exit;
    } elseif ($_POST['accion'] === 'toggle_course_payment' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $nuevoValor = !empty($_POST['nuevo_valor']) ? 1 : 0;
        $stmt = $pdo->prepare("
            UPDATE course_registrations
            SET payment_confirmed = ?, payment_confirmed_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END
            WHERE id = ?
        ");
        $stmt->execute([$nuevoValor, $nuevoValor, $registrationId]);
        if ($nuevoValor === 1) {
            try {
                runAutomations($pdo, $adminActual['id'] ?? null, $smtpConfig);
            } catch (Throwable $automationError) {
                error_log('No se pudo automatizar la confirmación del curso: ' . $automationError->getMessage());
            }
        }
        header('Location: index.php?msg=' . urlencode('Pago del curso actualizado.') . '&tab=registros');
        exit;
    } elseif ($_POST['accion'] === 'toggle_course_attendance' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $nuevoValor = !empty($_POST['nuevo_valor']) ? 1 : 0;
        $stmt = $pdo->prepare("
            UPDATE course_registrations
            SET attended = ?, attendance_marked_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END
            WHERE id = ?
        ");
        $stmt->execute([$nuevoValor, $nuevoValor, $registrationId]);
        header('Location: index.php?msg=' . urlencode('Asistencia del curso actualizada.') . '&tab=registros');
        exit;
    } elseif ($_POST['accion'] === 'upload_masterclass_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchMasterclassRegistrationById($pdo, $registrationId);
        if (!$registro) {
            $error = 'No se encontró el registro de masterclass.';
        } elseif (empty($registro['attended'])) {
            $error = 'Primero marca la asistencia para habilitar el certificado.';
        } else {
            try {
                $certificatePath = storeUploadedCertificate($_FILES['certificate_file'] ?? [], 'masterclass_' . $registrationId);
                if (!$certificatePath) {
                    throw new RuntimeException('Selecciona un archivo de certificado válido.');
                }
                if (!empty($registro['certificate_file'])) {
                    deleteCertificateFile($registro['certificate_file']);
                }
                $stmt = $pdo->prepare("
                    UPDATE masterclass_registrations
                    SET certificate_file = ?, certificate_uploaded_at = NOW(),
                        certificate_sent_at = NULL, certificate_sent_by = NULL
                    WHERE id = ?
                ");
                $stmt->execute([$certificatePath, $registrationId]);
                header('Location: index.php?msg=' . urlencode('Certificado de masterclass cargado.') . '&tab=registros');
                exit;
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'send_masterclass_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchMasterclassRegistrationById($pdo, $registrationId);
        if (!$registro || empty($registro['certificate_file'])) {
            $error = 'No hay certificado cargado para este registro.';
        } else {
            $absolutePath = getCertificateAbsolutePath($registro['certificate_file']);
            if (!$absolutePath || !is_file($absolutePath)) {
                $error = 'El archivo del certificado no está disponible.';
            } else {
            $result = sendPlatformMail(
                $registro['correo'],
                'Tu certificado - ' . ($registro['masterclass_title'] ?? 'Masterclass'),
                buildCertificateEmailHtml($registro['nombre'], $registro['masterclass_title'] ?? 'Masterclass', 'masterclass'),
                'contacto@smpro.mx',
                [[
                    'path' => $absolutePath,
                    'name' => basename((string) $absolutePath),
                ]],
                $smtpConfig
            );
            if (!empty($result['success'])) {
                $stmt = $pdo->prepare("
                    UPDATE masterclass_registrations
                    SET certificate_sent_at = NOW(), certificate_sent_by = ?
                    WHERE id = ?
                ");
                $stmt->execute([$adminActual['id'] ?? null, $registrationId]);
                header('Location: index.php?msg=' . urlencode('Certificado enviado al participante.') . '&tab=registros');
                exit;
            }
            $error = 'No se pudo enviar el certificado. ' . ($result['error'] ?? 'Verifica la configuración SMTP.');
            }
        }
    } elseif ($_POST['accion'] === 'delete_masterclass_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchMasterclassRegistrationById($pdo, $registrationId);
        if ($registro && !empty($registro['certificate_file'])) {
            deleteCertificateFile($registro['certificate_file']);
            $stmt = $pdo->prepare("
                UPDATE masterclass_registrations
                SET certificate_file = NULL, certificate_uploaded_at = NULL,
                    certificate_sent_at = NULL, certificate_sent_by = NULL
                WHERE id = ?
            ");
            $stmt->execute([$registrationId]);
            header('Location: index.php?msg=' . urlencode('Certificado eliminado.') . '&tab=registros');
            exit;
        }
        $error = 'No hay certificado para eliminar.';
    } elseif ($_POST['accion'] === 'delete_masterclass_registration' && !empty($_POST['registrationId'])) {
        if (!$puedeEliminarRegistros) {
            $error = 'No tienes permisos para eliminar registros.';
        } else {
            $registrationId = (int) $_POST['registrationId'];
            $registro = fetchMasterclassRegistrationById($pdo, $registrationId);
            if ($registro && !empty($registro['certificate_file'])) {
                deleteCertificateFile($registro['certificate_file']);
            }
            $stmt = $pdo->prepare("DELETE FROM masterclass_registrations WHERE id = ?");
            $stmt->execute([$registrationId]);
            header('Location: index.php?msg=' . urlencode('Registro de masterclass eliminado.') . '&tab=registros');
            exit;
        }
    } elseif ($_POST['accion'] === 'upload_course_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchCourseRegistrationById($pdo, $registrationId);
        if (!$registro) {
            $error = 'No se encontró el registro del curso.';
        } elseif (empty($registro['attended'])) {
            $error = 'Primero marca la asistencia para habilitar el certificado.';
        } else {
            try {
                $certificatePath = storeUploadedCertificate($_FILES['certificate_file'] ?? [], 'course_' . $registrationId);
                if (!$certificatePath) {
                    throw new RuntimeException('Selecciona un archivo de certificado válido.');
                }
                if (!empty($registro['certificate_file'])) {
                    deleteCertificateFile($registro['certificate_file']);
                }
                $stmt = $pdo->prepare("
                    UPDATE course_registrations
                    SET certificate_file = ?, certificate_uploaded_at = NOW(),
                        certificate_sent_at = NULL, certificate_sent_by = NULL
                    WHERE id = ?
                ");
                $stmt->execute([$certificatePath, $registrationId]);
                header('Location: index.php?msg=' . urlencode('Certificado del curso cargado.') . '&tab=registros');
                exit;
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'send_course_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchCourseRegistrationById($pdo, $registrationId);
        if (!$registro || empty($registro['certificate_file'])) {
            $error = 'No hay certificado cargado para este registro.';
        } else {
            $absolutePath = getCertificateAbsolutePath($registro['certificate_file']);
            if (!$absolutePath || !is_file($absolutePath)) {
                $error = 'El archivo del certificado no está disponible.';
            } else {
                $courseTitle = buildCourseDisplayName($registro['course_name'] ?? '', $registro['level_name'] ?? '');
                $result = sendPlatformMail(
                    $registro['correo'],
                    'Tu certificado - ' . $courseTitle,
                    buildCertificateEmailHtml($registro['nombre'], $courseTitle, 'curso'),
                    'contacto@smpro.mx',
                    [[
                        'path' => $absolutePath,
                        'name' => basename((string) $absolutePath),
                    ]],
                    $smtpConfig
                );
                if (!empty($result['success'])) {
                    $stmt = $pdo->prepare("
                        UPDATE course_registrations
                        SET certificate_sent_at = NOW(), certificate_sent_by = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$adminActual['id'] ?? null, $registrationId]);
                    header('Location: index.php?msg=' . urlencode('Certificado enviado al participante.') . '&tab=registros');
                    exit;
                }
                $error = 'No se pudo enviar el certificado. ' . ($result['error'] ?? 'Verifica la configuración SMTP.');
            }
        }
    } elseif ($_POST['accion'] === 'delete_course_certificate' && !empty($_POST['registrationId'])) {
        $registrationId = (int) $_POST['registrationId'];
        $registro = fetchCourseRegistrationById($pdo, $registrationId);
        if ($registro && !empty($registro['certificate_file'])) {
            deleteCertificateFile($registro['certificate_file']);
            $stmt = $pdo->prepare("
                UPDATE course_registrations
                SET certificate_file = NULL, certificate_uploaded_at = NULL,
                    certificate_sent_at = NULL, certificate_sent_by = NULL
                WHERE id = ?
            ");
            $stmt->execute([$registrationId]);
            header('Location: index.php?msg=' . urlencode('Certificado eliminado.') . '&tab=registros');
            exit;
        }
        $error = 'No hay certificado para eliminar.';
    } elseif ($_POST['accion'] === 'delete_course_registration' && !empty($_POST['registrationId'])) {
        if (!$puedeEliminarRegistros) {
            $error = 'No tienes permisos para eliminar registros.';
        } else {
            $registrationId = (int) $_POST['registrationId'];
            $registro = fetchCourseRegistrationById($pdo, $registrationId);
            if ($registro && !empty($registro['certificate_file'])) {
                deleteCertificateFile($registro['certificate_file']);
            }
            $stmt = $pdo->prepare("DELETE FROM course_registrations WHERE id = ?");
            $stmt->execute([$registrationId]);
            header('Location: index.php?msg=' . urlencode('Registro de curso eliminado.') . '&tab=registros');
            exit;
        }
    }
}

// Obtener mensaje de URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
}

$certificatePreview = null;
if (
    isset($_GET['preview_cert_type'], $_GET['preview_cert_id']) &&
    in_array($_GET['preview_cert_type'], ['masterclass', 'course'], true) &&
    is_numeric($_GET['preview_cert_id'])
) {
    $previewId = (int) $_GET['preview_cert_id'];
    if ($_GET['preview_cert_type'] === 'masterclass') {
        $registroPreview = fetchMasterclassRegistrationById($pdo, $previewId);
        if ($registroPreview && !empty($registroPreview['certificate_file'])) {
            $certificatePreview = [
                'type' => 'masterclass',
                'registration_id' => $previewId,
                'title' => $registroPreview['masterclass_title'],
                'participant' => $registroPreview['nombre'],
                'email' => $registroPreview['correo'],
                'certificate_file' => $registroPreview['certificate_file'],
                'email_html' => buildCertificateEmailHtml($registroPreview['nombre'], $registroPreview['masterclass_title'], 'masterclass'),
            ];
        }
    } else {
        $registroPreview = fetchCourseRegistrationById($pdo, $previewId);
        if ($registroPreview && !empty($registroPreview['certificate_file'])) {
            $courseTitle = buildCourseDisplayName($registroPreview['course_name'] ?? '', $registroPreview['level_name'] ?? '');
            $certificatePreview = [
                'type' => 'course',
                'registration_id' => $previewId,
                'title' => $courseTitle,
                'participant' => $registroPreview['nombre'],
                'email' => $registroPreview['correo'],
                'certificate_file' => $registroPreview['certificate_file'],
                'email_html' => buildCertificateEmailHtml($registroPreview['nombre'], $courseTitle, 'curso'),
            ];
        }
    }
}

// Función para generar código aleatorio
function generarCodigo($longitud = 8) {
    $caracteres = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $codigo = '';
    for ($i = 0; $i < $longitud; $i++) {
        $codigo .= $caracteres[rand(0, strlen($caracteres) - 1)];
    }
    return $codigo;
}

function generarMensajeCorreo($nombre, $curso, $fecha, $horario, $duracion_total, $numero_secciones, $horas_por_seccion, $link_zoom, $meeting_id, $password, $tipo_curso, $nivel_ofimatica = '') {
    $esMasterClass = stripos($curso, 'master class') !== false;
    $esOfimatica = stripos($curso, 'ofimática') !== false;
    $duracion_evento = $esMasterClass ? '2 horas' : ($duracion_total ? $duracion_total . ' horas' : 'Por definir');
    $nivelTexto = $esOfimatica && $nivel_ofimatica ? "Nivel: <strong>$nivel_ofimatica</strong>" : '';

    $mensaje = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Confirmación $curso</title>
</head>
<body style='margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;'>
    <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background-color: #f4f4f4; padding: 20px 0;'>
        <tr>
            <td align='center'>
                <table width='600' cellpadding='0' cellspacing='0' border='0' style='background-color: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                    <tr>
                        <td style='background: linear-gradient(135deg, #79fdb5ff 0%, #00ff73ff 100%); padding: 40px 30px; text-align: center;'>
                            <h1 style='color: #000000; margin: 0; font-size: 28px;'>🎉 ¡Registro Confirmado!</h1>
                            <p style='color: #000000; margin: 10px 0 0 0; font-size: 16px;'>$curso</p>
                            $nivelTexto
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 40px 30px;'>
                            <p style='color: #333333; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;'>Hola <strong>$nombre</strong>,</p>
                            <p style='color: #333333; font-size: 16px; line-height: 1.6; margin: 0 0 30px 0;'>¡Nos emociona tenerte con nosotros! Tu registro ha sido confirmado exitosamente.</p>
                            <table width='100%' cellpadding='15' cellspacing='0' border='0' style='background-color: #f9f9f9; border-left: 4px solid #4bc712; border-radius: 5px; margin-bottom: 25px;'>
                                <tr>
                                    <td>
                                        <h2 style='color: #333333; font-size: 20px; margin: 0 0 15px 0;'>📅 Detalles</h2>
                                        <p style='margin: 8px 0; color: #333333;'><strong>📆 Fecha:</strong> $fecha</p>
                                        <p style='margin: 8px 0; color: #333333;'><strong>🕐 Horario:</strong> $horario</p>
                                        <p style='margin: 8px 0; color: #333333;'><strong>⏱️ Duración:</strong> $duracion_evento</p>
                                        <p style='margin: 8px 0; color: #333333;'><strong>💻 Modalidad:</strong> Online vía Zoom</p>
                                    </td>
                                </tr>
                            </table>
                            <table width='100%' cellpadding='15' cellspacing='0' border='0' style='background-color: #f9f9f9; border-radius: 5px; margin-bottom: 25px;'>
                                <tr>
                                    <td align='center'>
                                        <h2 style='color: #333333; font-size: 20px; margin: 0 0 15px 0;'>🔗 Acceso</h2>
                                        <a href='$link_zoom' style='display: inline-block; background-color: #4bc712; color: #ffffff; text-decoration: none; padding: 15px 40px; border-radius: 25px; font-weight: bold; font-size: 16px;'>🎥 UNIRME A LA SESIÓN</a>
                                        <table width='100%' cellpadding='15' cellspacing='0' border='0' style='background-color: #fff3cd; border-radius: 5px; margin-top: 20px;'>
                                            <tr>
                                                <td style='text-align: center;'>
                                                    <p style='margin: 0; font-size: 14px; color: #856404;'><strong>📋 ID:</strong> $meeting_id<br><strong>Contraseña:</strong> $password</p>
                                                </td>
                                            </tr>
                                        </table>
                                        <p style='background-color: #d1ecf1; padding: 12px; border-radius: 5px; font-size: 13px; color: #0c5460; margin-top: 15px;'>💡 Te recomendamos unirte 5 minutos antes para verificar tu conexión.</p>
                                    </td>
                                </tr>
                            </table>
                            <p style='color: #333333; font-size: 16px; line-height: 1.6; margin: 20px 0;'>Si tienes alguna pregunta, contáctanos: <a href='mailto:contacto@smpro.mx' style='color: #4bc712;'>contacto@smpro.mx</a></p>
                            <p style='color: #333333; font-size: 16px; line-height: 1.6; margin: 0;'>¡Nos vemos pronto!<br>Equipo SmPro</p>
                        </td>
                    </tr>
                    <tr>
                        <td style='background-color: #f4f4f4; padding: 30px; text-align: center; border-top: 2px solid #dddddd;'>
                            <p style='color: #666666; font-size: 12px; margin: 0;'>Este correo fue enviado porque te registraste en nuestro curso.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>";

    return $mensaje;
}

// Si se solicita vía AJAX un código aleatorio
if (isset($_GET['generar_aleatorio'])) {
    header('Content-Type: application/json');
    echo json_encode(['codigo' => generarCodigo()]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestión de Códigos</title>
    <link rel="shortcut icon" href="../img/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
    /* ============================================================
       PANEL DE ADMINISTRACIÓN - ESTILO PROFESIONAL UNIFICADO
       Coherente con el login (blanco/gris, sombras suaves, 
       acento verde #4bc712, tipografía cuidada)
    ============================================================ */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
        background: #f1f5f9;
        color: #0f172a;
        padding: 24px;
    }

    /* ---- Contenedor principal ---- */
    .admin-wrapper {
        max-width: 1400px;
        margin: 0 auto;
    }

    /* ---- Cabecera superior ---- */
    .top-bar {
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.04);
        padding: 18px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 28px;
    }

    .top-bar h1 {
        font-size: 1.5rem;
        font-weight: 600;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .top-bar h1 i {
        color: #4bc712;
    }

    .user-section {
        display: flex;
        align-items: center;
        gap: 16px;
        font-weight: 500;
        color: #334155;
    }

    .btn-logout {
        background: transparent;
        border: 1.5px solid #dc2626;
        color: #dc2626;
        padding: 8px 18px;
        border-radius: 30px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-logout:hover {
        background: #fef2f2;
        border-color: #b91c1c;
        color: #b91c1c;
    }

    /* ---- Alertas ---- */
    .alert {
        padding: 14px 18px;
        border-radius: 14px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        border: 1px solid;
    }

    .alert-success {
        background: #f0fdf4;
        color: #166534;
        border-color: #bbf7d0;
    }

    .alert-danger {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }

    .alert .close-btn {
        margin-left: auto;
        background: none;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
        opacity: 0.6;
    }

    /* ---- Pestañas de navegación ---- */
    .custom-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 28px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 0;
        flex-wrap: wrap;
    }

    .tab-button {
        background: none;
        border: none;
        padding: 12px 24px;
        font-weight: 500;
        color: #64748b;
        border-bottom: 3px solid transparent;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 0.9rem;
    }

    .tab-button:hover {
        color: #0f172a;
        border-bottom-color: #cbd5e1;
    }

    .tab-button.active {
        color: #0f172a;
        font-weight: 600;
        border-bottom-color: #4bc712;
    }

    /* ---- Tarjeta contenedora del contenido activo ---- */
    .tab-content-card {
        background: #ffffff;
        border-radius: 20px;
        padding: 28px;
        box-shadow: 0 12px 30px rgba(0,0,0,0.04);
    }

    /* ========== ADAPTACIÓN DE ELEMENTOS INTERNOS (Tarjetas, tablas, formularios, etc.) ========== */
    /* Reestilizamos todos los componentes de Bootstrap para que sean coherentes */

    .card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        margin-bottom: 24px;
    }

    .card-header {
        border-radius: 16px 16px 0 0 !important;
        padding: 14px 20px;
        font-weight: 600;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        color: #0f172a;
    }

    /* Colores de cabeceras personalizados */
    .card-header.bg-success {
        background: #4bc712 !important;
        color: #fff !important;
    }
    .card-header.bg-secondary {
        background: #64748b !important;
        color: #fff !important;
    }
    .card-header.bg-info {
        background: #0ea5e9 !important;
        color: #fff !important;
    }
    .card-header.bg-warning {
        background: #f59e0b !important;
        color: #0f172a !important;
    }
    .card-header.bg-dark {
        background: #0f172a !important;
        color: #fff !important;
    }
    .card-header.bg-light {
        background: #f8fafc !important;
        color: #0f172a !important;
        border-bottom: 1px solid #e2e8f0;
    }

    .card-body {
        padding: 20px;
    }

    /* Tablas */
    .table {
        width: 100%;
        border-collapse: collapse;
        color: #334155;
        margin-bottom: 0;
    }

    .table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 600;
        padding: 12px 14px;
        border-bottom: 2px solid #e2e8f0;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .table-hover tbody tr:hover {
        background-color: #f8fafc;
    }

    .table-striped tbody tr:nth-child(odd) {
        background-color: #fafbfc;
    }

    .table-sm th,
    .table-sm td {
        padding: 8px 12px;
        font-size: 0.8rem;
    }

    /* Badges */
    .badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: 0.3px;
    }

    .badge.bg-success { background: #dcfce7 !important; color: #15803d !important; }
    .badge.bg-secondary { background: #f1f5f9 !important; color: #475569 !important; border: 1px solid #e2e8f0; }
    .badge.bg-info { background: #e0f2fe !important; color: #0369a1 !important; }
    .badge.bg-warning { background: #fef9c3 !important; color: #854d0e !important; }
    .badge.bg-dark { background: #0f172a !important; color: #fff !important; }
    .badge.bg-light { background: #f8fafc !important; color: #0f172a !important; border: 1px solid #e2e8f0; }

    /* Formularios */
    .form-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }

    .form-control,
    .form-select {
        width: 100%;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.9rem;
        color: #0f172a;
        transition: all 0.2s;
    }

    .form-control:focus,
    .form-select:focus {
        outline: none;
        border-color: #4bc712;
        box-shadow: 0 0 0 3px rgba(75, 199, 18, 0.15);
        background: #fff;
    }

    .input-group {
        display: flex;
    }

    .input-group .form-control {
        border-radius: 10px 0 0 10px;
    }

    .input-group .btn-outline-secondary {
        border-radius: 0 10px 10px 0;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
    }

    /* Botones */
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
        border-radius: 10px;
        padding: 10px 20px;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.2s;
        border: 1.5px solid transparent;
        text-decoration: none;
    }

    .btn-success { background: #4bc712; color: #fff; border-color: #4bc712; }
    .btn-success:hover { background: #3fa80e; border-color: #3fa80e; }
    .btn-secondary { background: #e2e8f0; color: #334155; border-color: #cbd5e1; }
    .btn-secondary:hover { background: #cbd5e1; }
    .btn-info { background: #0ea5e9; color: #fff; border-color: #0ea5e9; }
    .btn-info:hover { background: #0284c7; }
    .btn-warning { background: #f59e0b; color: #0f172a; border-color: #f59e0b; }
    .btn-warning:hover { background: #d97706; }
    .btn-dark { background: #0f172a; color: #fff; border-color: #0f172a; }
    .btn-dark:hover { background: #1e293b; }
    .btn-light { background: #f8fafc; color: #0f172a; border-color: #e2e8f0; }
    .btn-light:hover { background: #e2e8f0; }
    .btn-outline-success { background: transparent; color: #4bc712; border-color: #4bc712; }
    .btn-outline-success:hover { background: #4bc712; color: #fff; }
    .btn-outline-secondary { background: transparent; color: #64748b; border-color: #64748b; }
    .btn-outline-secondary:hover { background: #64748b; color: #fff; }
    .btn-outline-primary { background: transparent; color: #4bc712; border-color: #4bc712; }
    .btn-outline-primary:hover { background: #4bc712; color: #fff; }
    .btn-outline-danger { background: transparent; color: #dc2626; border-color: #dc2626; }
    .btn-outline-danger:hover { background: #dc2626; color: #fff; }
    .btn-outline-dark { background: transparent; color: #0f172a; border-color: #0f172a; }
    .btn-outline-dark:hover { background: #0f172a; color: #fff; }
    .btn-outline-info { background: transparent; color: #0ea5e9; border-color: #0ea5e9; }
    .btn-outline-info:hover { background: #0ea5e9; color: #fff; }
    .btn-link { background: none; border: none; padding: 0; color: #0f172a; }
    .btn-sm { padding: 6px 14px; font-size: 0.8rem; border-radius: 8px; }

    /* Iconos de acciones en tablas */
    .table-actions i {
        margin: 0 5px;
        cursor: pointer;
        color: #64748b;
        transition: color 0.2s;
    }
    .table-actions i:hover { color: #0f172a; }
    .text-primary i, .text-primary { color: #4bc712 !important; }
    .text-danger i, .text-danger { color: #dc2626 !important; }

    /* Form check (switch) */
    .form-check {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .form-check-input {
        width: 2.2em;
        height: 1.2em;
        background: #e2e8f0;
        border-radius: 1em;
        appearance: none;
        cursor: pointer;
        transition: background 0.2s;
        border: 1px solid #cbd5e1;
    }
    .form-check-input:checked {
        background: #4bc712;
        border-color: #4bc712;
    }

    /* Útiles */
    .mb-3 { margin-bottom: 16px; }
    .mb-4 { margin-bottom: 24px; }
    .mt-2 { margin-top: 10px; }
    .mt-3 { margin-top: 16px; }
    .mt-4 { margin-top: 24px; }
    .me-1 { margin-right: 5px; }
    .me-2 { margin-right: 10px; }
    .me-3 { margin-right: 16px; }
    .ms-1 { margin-left: 5px; }
    .ms-2 { margin-left: 10px; }
    .gap-2 { gap: 10px; }
    .d-flex { display: flex; }
    .flex-wrap { flex-wrap: wrap; }
    .justify-content-between { justify-content: space-between; }
    .align-items-center { align-items: center; }
    .d-inline { display: inline; }

    .row {
        display: flex;
        flex-wrap: wrap;
        margin: -8px;
    }
    .col-md-2, .col-md-3, .col-md-4, .col-md-6, .col-lg-4, .col-lg-6, .col-12 {
        padding: 8px;
    }
    .col-md-2 { width: 16.666%; }
    .col-md-3 { width: 25%; }
    .col-md-4 { width: 33.333%; }
    .col-md-6 { width: 50%; }
    .col-lg-4 { width: 33.333%; }
    .col-lg-6 { width: 50%; }
    .col-12 { width: 100%; }

    .shadow-sm { box-shadow: 0 2px 8px rgba(0,0,0,0.04) !important; }
    .table-responsive { overflow-x: auto; }

    /* Responsive */
    @media (max-width: 768px) {
        .top-bar { flex-direction: column; align-items: flex-start; gap: 10px; }
        .custom-tabs { overflow-x: auto; flex-wrap: nowrap; }
        .col-md-2, .col-md-3, .col-md-4, .col-md-6,
        .col-lg-4, .col-lg-6 { width: 100%; }
    }
</style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-tags text-success"></i> Administración de Códigos</h1>
            <div class="d-flex align-items-center gap-3">
                <img src="<?= getAdminAvatarUrl($adminActual ?? []) ?>" alt="Avatar" width="40" height="40" class="rounded-circle border border-2 border-light shadow-sm">
                <span class="me-3">Bienvenido, <?= htmlspecialchars($_SESSION['admin_nombre']) ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Salir</a>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show" id="alertMensaje" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" id="alertError" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php
        // Obtener pestaña activa desde URL o hash
        $tabActiva = isset($_GET['tab']) ? (string) $_GET['tab'] : (isset($_GET['msg']) ? 'codigos' : '');
        $tabsPermitidas = ['codigos', 'socios', 'cursos', 'registros', 'perfil', 'config', ''];
        if ($puedeGestionarAdmins) {
            $tabsPermitidas[] = 'admin';
        }
        if (!in_array($tabActiva, $tabsPermitidas, true)) {
            $tabActiva = 'codigos';
        }
        ?>
        
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === '' || $tabActiva === 'codigos') ? 'active' : '' ?>" id="codigos-tab" data-bs-toggle="tab" data-bs-target="#codigos" type="button" role="tab">Códigos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'socios') ? 'active' : '' ?>" id="socios-tab" data-bs-toggle="tab" data-bs-target="#socios" type="button" role="tab">Socios</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'cursos') ? 'active' : '' ?>" id="cursos-tab" data-bs-toggle="tab" data-bs-target="#cursos" type="button" role="tab">Cursos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'perfil') ? 'active' : '' ?>" id="perfil-tab" data-bs-toggle="tab" data-bs-target="#perfil" type="button" role="tab">Perfil</button>
            </li>
            <?php if ($puedeGestionarAdmins): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'admin') ? 'active' : '' ?>" id="admin-tab" data-bs-toggle="tab" data-bs-target="#administradores" type="button" role="tab">Crear Administradores</button>
            </li>
            <?php endif; ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'config') ? 'active' : '' ?>" id="config-tab" data-bs-toggle="tab" data-bs-target="#configuracion" type="button" role="tab">Contenido / Correos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'registros') ? 'active' : '' ?>" id="registros-tab" data-bs-toggle="tab" data-bs-target="#registros" type="button" role="tab">Registros</button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Pestaña Códigos -->
            <?php include __DIR__ . '/tabs/tab-codigos.php'; ?>

            <!-- Pestaña Socios -->
            <?php include __DIR__ . '/tabs/tab-socios.php'; ?>

            <!-- Pestaña Cursos -->
            <?php include __DIR__ . '/tabs/tab-cursos.php'; ?>

            <!-- Pestaña Perfil -->
            <?php include __DIR__ . '/tabs/tab-profile.php'; ?>

            <!-- Pestaña Administradores -->
            <?php if ($puedeGestionarAdmins): ?>
                <?php include __DIR__ . '/tabs/tab-admin.php'; ?>
            <?php endif; ?>

            <!-- Pestaña Contenido / Correos -->
            <?php include __DIR__ . '/tabs/tab-config.php'; ?>

            <!-- Pestaña Registros -->
            <?php include __DIR__ . '/tabs/tab-registros.php'; ?>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const nivelesPorCursoCodigo = <?= json_encode($nivelesPorCursoMap, JSON_UNESCAPED_UNICODE) ?>;
        const eventosCorreoManual = <?= json_encode($eventosCorreoManual, JSON_UNESCAPED_UNICODE) ?>;
        const masterClassCorreoTitulo = <?= json_encode($masterClassConfig['title'] ?? '', JSON_UNESCAPED_UNICODE) ?>;

        function normalizarTextoAdmin(texto) {
            return (texto || '')
                .toString()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function actualizarNivelesCodigo(selectedNivel = '') {
            const cursoSelect = document.getElementById('cursoSelect');
            const nivelSection = document.getElementById('codigoNivelSection');
            const nivelSelect = document.getElementById('codigoNivelSelect');
            if (!cursoSelect || !nivelSection || !nivelSelect) return;

            const cursoId = cursoSelect.value;
            const selectedOption = cursoSelect.options[cursoSelect.selectedIndex];
            const esPorNivel = selectedOption && selectedOption.dataset.tipo === 'por_nivel';

            nivelSelect.innerHTML = '<option value="">Seleccione nivel...</option>';
            nivelSelect.required = false;

            if (!cursoId || !esPorNivel) {
                nivelSection.style.display = 'none';
                nivelSelect.value = '';
                return;
            }

            const niveles = nivelesPorCursoCodigo[cursoId] || [];
            niveles.forEach((nivel) => {
                const option = document.createElement('option');
                option.value = nivel.id;
                option.textContent = nivel.nombre;
                if (String(selectedNivel) === String(nivel.id)) {
                    option.selected = true;
                }
                nivelSelect.appendChild(option);
            });

            nivelSection.style.display = 'block';
            nivelSelect.required = true;
        }

        function generarCodigoAleatorio() {
            fetch('?generar_aleatorio=1')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('codigoInput').value = data.codigo;
                });
        }

        function editarCodigo(cod) {
            document.getElementById('codigoId').value = cod.id;
            document.getElementById('codigoInput').value = cod.codigo;
            document.getElementById('socioSelect').value = cod.id_socio;
            document.getElementById('cursoSelect').value = cod.id_curso;
            actualizarNivelesCodigo(cod.id_nivel || '');
            document.getElementById('precioEspecial').value = cod.precio_especial || '';
            document.getElementById('stripeLinkCodigo').value = cod.stripe_link || '';
            document.getElementById('fechaExpiracion').value = cod.fecha_expiracion ? cod.fecha_expiracion.replace(' ', 'T') : '';
            document.getElementById('activoCheck').checked = cod.activo == 1;
        }

        function limpiarFormulario() {
            document.getElementById('codigoId').value = '';
            document.getElementById('formCodigo').reset();
            document.getElementById('activoCheck').checked = true;
            actualizarNivelesCodigo();
        }

        function editarSocioCurso(rel) {
            document.getElementById('socioCursoOriginalSocioId').value = rel.id_socio;
            document.getElementById('socioCursoOriginalCursoId').value = rel.id_curso;
            document.getElementById('socioRelSelect').value = rel.id_socio;
            document.getElementById('cursoRelSelect').value = rel.id_curso;
            document.getElementById('socioRelSelect').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioSocioCurso() {
            const socioId = document.getElementById('socioCursoOriginalSocioId');
            const cursoId = document.getElementById('socioCursoOriginalCursoId');
            const form = document.getElementById('formSocioCurso');
            if (socioId) socioId.value = '';
            if (cursoId) cursoId.value = '';
            if (form) form.reset();
        }

        function editarSocio(socio) {
            document.getElementById('socioId').value = socio.id;
            document.getElementById('socioNombre').value = socio.nombre;
            document.getElementById('activoSocioCheck').checked = socio.activo == 1;
            document.getElementById('socioNombre').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioSocio() {
            document.getElementById('socioId').value = '';
            document.getElementById('formSocio').reset();
            document.getElementById('activoSocioCheck').checked = true;
        }

        function actualizarPreviewIconoCurso(icono) {
            const iconoNormalizado = (icono || '').toString().trim() || 'fa-book';
            const input = document.getElementById('cursoIcono');
            const preview = document.getElementById('iconoPreview');
            if (input) {
                input.value = iconoNormalizado;
            }
            if (preview) {
                preview.className = 'fas ' + iconoNormalizado;
            }

            document.querySelectorAll('.curso-icon-option').forEach((button) => {
                const isActive = button.dataset.icon === iconoNormalizado;
                button.classList.toggle('btn-success', isActive);
                button.classList.toggle('text-white', isActive);
                button.classList.toggle('btn-light', !isActive);
            });
        }

        function toggleSelectorIconosCurso(forceOpen = null) {
            const panel = document.getElementById('cursoIconoSelectorPanel');
            const trigger = document.getElementById('cursoIconoSelectorToggle');
            if (!panel) return;

            const shouldOpen = forceOpen === null ? panel.style.display === 'none' : !!forceOpen;
            panel.style.display = shouldOpen ? 'block' : 'none';
            if (trigger) {
                trigger.innerHTML = shouldOpen ? 'Ocultar iconos' : 'Elegir icono';
            }

            if (shouldOpen) {
                const filtro = document.getElementById('cursoIconoFiltro');
                if (filtro) {
                    filtro.focus();
                }
            }
        }

        function seleccionarIconoCurso(icono) {
            actualizarPreviewIconoCurso(icono);
        }

        function filtrarIconosCurso() {
            const filtro = document.getElementById('cursoIconoFiltro');
            const texto = normalizarTextoAdmin(filtro ? filtro.value : '');
            document.querySelectorAll('.curso-icon-option').forEach((button) => {
                const etiqueta = normalizarTextoAdmin(button.dataset.iconLabel || button.dataset.icon || '');
                button.style.display = etiqueta.includes(texto) ? 'inline-flex' : 'none';
            });
        }

        function setReportFilterGroupVisible(groupId, visible) {
            const group = document.getElementById(groupId);
            if (!group) return;

            group.style.display = visible ? '' : 'none';
            group.querySelectorAll('.report-filter-input').forEach((input) => {
                input.disabled = !visible;
            });
        }

        function reportHasSelectedCourseWithLevels() {
            const courseSelect = document.getElementById('reportCoursesSelect');
            if (!courseSelect || courseSelect.disabled) return false;

            return Array.from(courseSelect.selectedOptions).some((option) => option.dataset.hasLevels === '1');
        }

        function updateReportFiltersVisibility() {
            const scopeSelect = document.getElementById('reportScopeSelect');
            const modeSelect = document.getElementById('reportModeSelect');
            if (!scopeSelect || !modeSelect) return;

            const scope = scopeSelect.value;
            const mode = modeSelect.value;
            const isCustom = mode === 'custom';
            const showMasterclass = isCustom && (scope === 'general' || scope === 'masterclass');
            const showCourses = isCustom && (scope === 'general' || scope === 'courses');
            const showLevels = showCourses && reportHasSelectedCourseWithLevels();

            setReportFilterGroupVisible('reportDateFromGroup', isCustom);
            setReportFilterGroupVisible('reportDateToGroup', isCustom);
            setReportFilterGroupVisible('reportMasterclassGroup', showMasterclass);
            setReportFilterGroupVisible('reportCoursesGroup', showCourses);
            setReportFilterGroupVisible('reportLevelsGroup', showLevels);

            const help = document.getElementById('reportFiltersHelp');
            if (help) {
                help.style.display = isCustom ? '' : 'none';
            }
        }

        // Funciones para Cursos
        function editarCurso(curso) {
            if (typeof curso === 'string') {
                try {
                    curso = JSON.parse(curso);
                } catch (e) {
                    console.error('Error parsing curso JSON:', e, curso);
                    return;
                }
            }
            document.getElementById('cursoId').value = curso.id;
            document.getElementById('cursoNombre').value = curso.nombre;
            document.getElementById('cursoDescripcion').value = curso.descripcion || '';
            document.getElementById('cursoTipo').value = curso.id_tipo || 1;
            document.getElementById('cursoPrecio').value = curso.precio !== null && curso.precio !== undefined ? curso.precio : '';
            document.getElementById('cursoStripeLink').value = curso.stripe_link || '';
            document.getElementById('cursoActivoCheck').checked = curso.activo == 1;
            document.getElementById('cursoImagenActual').value = curso.imagen_archivo || '';
            
            // Mostrar preview de imagen si existe
            if (curso.imagen_url) {
                const previewDiv = document.getElementById('imagenPreview');
                const previewImg = document.getElementById('imagenPreviewImg');
                previewImg.src = curso.imagen_url;
                previewDiv.style.display = 'block';
            }
            
            toggleIconoCurso();
            document.getElementById('cursoNombre').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioCurso() {
            document.getElementById('cursoId').value = '';
            document.getElementById('formCurso').reset();
            document.getElementById('cursoActivoCheck').checked = true;
            document.getElementById('cursoPrecio').value = '';
            document.getElementById('cursoStripeLink').value = '';
            document.getElementById('cursoImagenActual').value = '';
            document.getElementById('imagenPreview').style.display = 'none';
            toggleIconoCurso();
        }

        function previewImagenCurso(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewDiv = document.getElementById('imagenPreview');
                    const previewImg = document.getElementById('imagenPreviewImg');
                    previewImg.src = e.target.result;
                    previewDiv.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }

        function toggleIconoCurso() {
            const tipo = document.getElementById('cursoTipo').value;
            const precioSection = document.getElementById('cursoPrecioSection');
            const stripeSection = document.getElementById('cursoStripeSection');
            
            // La sección de imagen SIEMPRE está visible (cambio de requerimiento)
            
            if (precioSection) {
                precioSection.style.display = tipo === '1' ? 'block' : 'none';
            }
            if (stripeSection) {
                stripeSection.style.display = tipo === '1' ? 'block' : 'none';
            }
        }

        function toggleNivelesSection() {
            const tipo = document.getElementById('cursoTipo').value;
            const nivelSelect = document.getElementById('nivelSelect');
            if (nivelSelect) {
                nivelSelect.disabled = tipo !== '2';
            }
        }

        function cargarNivelesDisponibles() {
            // Función para cargar niveles disponibles cuando se selecciona un curso
            const cursoId = document.getElementById('cursoNivelSelect').value;
            if (cursoId) {
                // Habilitar el select de niveles
                document.getElementById('nivelSelect').disabled = false;
                // Limpiar campos
                document.getElementById('precioNivelInput').value = '';
                document.getElementById('stripeLinkNivel').value = '';
                document.getElementById('cursoNivelOriginal').value = '';
            } else {
                document.getElementById('nivelSelect').disabled = true;
            }
        }

        function cargarPrecioNivel() {
            const cursoId = document.getElementById('cursoNivelSelect').value;
            const nivelId = document.getElementById('nivelSelect').value;
            
            if (cursoId && nivelId) {
                // Buscar si existe precio para este curso y nivel
                fetch(`?cargar_precio_nivel=1&curso=${cursoId}&nivel=${nivelId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.precio) {
                            document.getElementById('precioNivelInput').value = data.precio.precio;
                            document.getElementById('stripeLinkNivel').value = data.precio.stripe_link;
                            document.getElementById('cursoNivelOriginal').value = `${cursoId}-${nivelId}`;
                        } else {
                            document.getElementById('precioNivelInput').value = '';
                            document.getElementById('stripeLinkNivel').value = '';
                            document.getElementById('cursoNivelOriginal').value = '';
                        }
                    })
                    .catch(error => console.error('Error cargando precio:', error));
            }
        }

        function editarPreciosNivel(cursoId) {
            // Seleccionar el curso en el formulario de precios
            document.getElementById('cursoNivelSelect').value = cursoId;
            cargarNivelesDisponibles();
            
            // Enfocar el formulario de precios
            document.getElementById('cursoNivelSelect').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioPrecioNivel() {
            document.getElementById('cursoNivelSelect').value = '';
            document.getElementById('nivelSelect').value = '';
            document.getElementById('precioNivelInput').value = '';
            document.getElementById('stripeLinkNivel').value = '';
            document.getElementById('cursoNivelOriginal').value = '';
        }

        function editarAdmin(admin) {
            if (typeof admin === 'string') {
                try {
                    admin = JSON.parse(admin);
                } catch (e) {
                    console.error('Error parsing admin JSON:', e, admin);
                    return;
                }
            }
            document.getElementById('adminId').value = admin.id;
            document.getElementById('adminUsuario').value = admin.usuario;
            document.getElementById('adminCorreo').value = admin.correo || '';
            document.getElementById('adminNombre').value = admin.nombre || '';
            document.getElementById('adminPassword').value = '';
            document.getElementById('adminConfirmPassword').value = '';
            const adminActivoCheck = document.getElementById('adminActivoCheck');
            const adminRoleBadge = document.getElementById('adminRoleBadge');
            const generarPasswordCheck = document.getElementById('generarPasswordCheck');
            if (adminActivoCheck) {
                adminActivoCheck.checked = admin.id == 1 ? true : admin.activo == 1;
                adminActivoCheck.disabled = admin.id == 1;
            }
            if (adminRoleBadge) {
                adminRoleBadge.textContent = admin.id == 1
                    ? 'Administrador principal fijo (ID 1)'
                    : 'Administrador secundario';
            }
            if (generarPasswordCheck) {
                generarPasswordCheck.checked = false;
                toggleRandomPassword();
            }
            document.getElementById('requiredPassword').textContent = '';
            document.getElementById('adminPassword').removeAttribute('required');
            document.getElementById('adminUsuario').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioAdmin() {
            document.getElementById('adminId').value = '';
            document.getElementById('formAdmin').reset();
            const adminActivoCheck = document.getElementById('adminActivoCheck');
            const adminRoleBadge = document.getElementById('adminRoleBadge');
            const generarPasswordCheck = document.getElementById('generarPasswordCheck');
            if (adminActivoCheck) {
                adminActivoCheck.checked = true;
                adminActivoCheck.disabled = false;
            }
            if (adminRoleBadge) {
                adminRoleBadge.textContent = 'Se creará como administrador secundario';
            }
            if (generarPasswordCheck) {
                generarPasswordCheck.checked = false;
            }
            document.getElementById('requiredPassword').textContent = '*';
            document.getElementById('adminPassword').setAttribute('required', 'required');
            toggleRandomPassword();
        }

        function toggleRandomPassword() {
            const generarPasswordCheck = document.getElementById('generarPasswordCheck');
            const adminPassword = document.getElementById('adminPassword');
            const adminConfirmPassword = document.getElementById('adminConfirmPassword');
            const requiredPassword = document.getElementById('requiredPassword');

            if (generarPasswordCheck && generarPasswordCheck.checked) {
                adminPassword.value = '';
                adminConfirmPassword.value = '';
                adminPassword.removeAttribute('required');
                adminConfirmPassword.removeAttribute('required');
                requiredPassword.textContent = '';
            } else {
                adminPassword.setAttribute('required', 'required');
                requiredPassword.textContent = '*';
            }
        }

        // Actualizar previsualización del icono mientras se escribe
        document.getElementById('cursoIcono')?.addEventListener('input', function() {
            actualizarPreviewIconoCurso(this.value);
        });

        let modoGuardadoConfig = 'masterclass';

        function prepararGuardadoMasterClass() {
            modoGuardadoConfig = 'masterclass';
            const actionInput = document.getElementById('configActionInput');
            if (actionInput) actionInput.value = 'guardar_masterclass';
        }

        function prepararGuardadoEventos() {
            modoGuardadoConfig = 'eventos';
            const actionInput = document.getElementById('configActionInput');
            if (actionInput) actionInput.value = 'guardar_eventos';
        }

        function usarMasterClassEnEvento(button) {
            const row = button.closest('.event-row');
            if (!row) return;

            const title = document.querySelector('input[name="masterClassTitle"]');
            const date = document.querySelector('input[name="masterClassDate"]');
            const time = document.querySelector('input[name="masterClassTime"]');
            const modalidad = document.querySelector('input[name="masterClassModalidad"]');

            const tipo = row.querySelector('.event-tipo');
            const fecha = row.querySelector('.event-fecha');
            const hora = row.querySelector('.event-hora');
            const titulo = row.querySelector('.event-titulo');
            const modalidadInput = row.querySelector('.event-modalidad');

            if (tipo) {
                tipo.value = 'masterclass';
                // Disparar el evento change para autocompletar
                tipo.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (fecha && date) fecha.value = date.value;
            if (hora && time) hora.value = time.value;
            if (titulo && title) titulo.value = title.value;
            if (modalidadInput && modalidad) modalidadInput.value = modalidad.value;

            actualizarEventosJson();
        }

        // Función para manejar el cambio de tipo de evento
        function onChangeTipoEvento(select) {
            const row = select.closest('.event-row');
            if (!row) return;

            const tipo = select.value;
            const tituloInput = row.querySelector('.event-titulo');
            const tituloContainer = tituloInput.parentElement;
            
            // Eliminar cualquier select de cursos anterior
            const existingSelect = row.querySelector('.curso-select-container');
            if (existingSelect) {
                existingSelect.remove();
            }
            
            if (tipo === 'masterclass') {
                // Autocompletar con el título de la Master Class
                const masterClassTitle = document.querySelector('input[name="masterClassTitle"]');
                if (masterClassTitle && masterClassTitle.value) {
                    tituloInput.value = masterClassTitle.value;
                }
            } else if (tipo === 'curso') {
                // Crear un select con los cursos disponibles
                const cursosData = document.getElementById('cursosDataJson');
                if (cursosData && cursosData.value) {
                    try {
                        const cursos = JSON.parse(cursosData.value);
                        if (cursos && cursos.length > 0) {
                            // Crear contenedor para el select
                            const selectContainer = document.createElement('div');
                            selectContainer.className = 'curso-select-container mb-2';
                            selectContainer.style.marginTop = '8px';
                            
                            const selectHtml = document.createElement('select');
                            selectHtml.className = 'form-select form-select-sm';
                            selectHtml.id = 'cursoSelect_' + Date.now();
                            selectHtml.innerHTML = '<option value="">-- Selecciona un curso --</option>' +
                                cursos.map(curso => `<option value="${curso.nombre}">${curso.nombre}</option>`).join('');
                            
                            selectHtml.addEventListener('change', function() {
                                if (this.value) {
                                    tituloInput.value = this.value;
                                }
                            });
                            
                            selectContainer.appendChild(selectHtml);
                            tituloContainer.appendChild(selectContainer);
                            
                            // Enfocar el select
                            setTimeout(() => selectHtml.focus(), 100);
                        } else {
                            alert('No hay cursos disponibles.');
                        }
                    } catch (e) {
                        console.error('Error al parsear cursos:', e);
                        alert('Error al cargar cursos.');
                    }
                } else {
                    alert('No hay cursos disponibles.');
                }
            }
            // Para 'evento', 'taller', 'webinar' no hace nada especial
            
            actualizarEventosJson();
        }

        function actualizarEventosJson() {
            const rows = document.querySelectorAll('.event-row');
            const eventos = [];
            rows.forEach(row => {
                const tipo = row.querySelector('.event-tipo') ? row.querySelector('.event-tipo').value.trim() : 'otro';
                const fecha = row.querySelector('.event-fecha').value.trim();
                const hora = row.querySelector('.event-hora').value.trim();
                const titulo = row.querySelector('.event-titulo').value.trim();
                const modalidad = row.querySelector('.event-modalidad').value.trim();
                if (fecha && hora && titulo) {
                    eventos.push({ tipo, fecha, hora, titulo, modalidad });
                }
            });
            document.getElementById('calendarEventsJson').value = JSON.stringify(eventos);
        }

        function eliminarEventoRow(button) {
            const row = button.closest('.event-row');
            if (row) {
                row.remove();
                actualizarEventosJson();
            }
        }

        function crearEventoRow(data = {}) {
            const container = document.getElementById('eventRows');
            const row = document.createElement('div');
            row.className = 'event-row border rounded p-3 mb-3';
            
            row.innerHTML = `
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Tipo</label>
                        <select class="form-select event-tipo" onchange="onChangeTipoEvento(this)">
                            <option value="evento" ${!data.tipo || data.tipo === 'evento' ? 'selected' : ''}>Evento</option>
                            <option value="masterclass" ${data.tipo === 'masterclass' ? 'selected' : ''}>Master Class</option>
                            <option value="curso" ${data.tipo === 'curso' ? 'selected' : ''}>Curso</option>
                            <option value="taller" ${data.tipo === 'taller' ? 'selected' : ''}>Taller</option>
                            <option value="webinar" ${data.tipo === 'webinar' ? 'selected' : ''}>Webinar</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha</label>
                        <input type="date" class="form-control event-fecha" value="${data.fecha || ''}" required>
                        <div class="invalid-feedback">Selecciona una fecha válida.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Hora</label>
                        <input type="time" class="form-control event-hora" value="${data.hora || ''}" required>
                        <div class="invalid-feedback">Selecciona una hora válida.</div>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-primary btn-sm flex-fill" onclick="usarMasterClassEnEvento(this)">Usar Master</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarEventoRow(this)" title="Eliminar">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-12 mt-2">
                        <label class="form-label">Título</label>
                        <input type="text" class="form-control event-titulo" value="${data.titulo || ''}" placeholder="Master Class: ..." required>
                        <div class="invalid-feedback">Ingresa el nombre del evento.</div>
                    </div>
                    <div class="col-md-12 mt-2">
                        <label class="form-label">Modalidad</label>
                        <input type="text" class="form-control event-modalidad" value="${data.modalidad || ''}" placeholder="Zoom en vivo">
                    </div>
                </div>
            `;
            
            // Agregar event listener para el cambio de tipo
            const tipoSelect = row.querySelector('.event-tipo');
            tipoSelect.addEventListener('change', function() {
                onChangeTipoEvento(this);
            });
            
            // Si hay datos iniciales y tipo, aplicar la lógica
            if (data.titulo && data.tipo === 'curso') {
                setTimeout(() => {
                    onChangeTipoEvento(tipoSelect);
                    // Después de crear el select, seleccionar el curso
                    setTimeout(() => {
                        const selectCurso = row.querySelector('.curso-select-container select');
                        if (selectCurso) {
                            selectCurso.value = data.titulo;
                        }
                    }, 150);
                }, 100);
            } else if (data.titulo) {
                setTimeout(() => onChangeTipoEvento(tipoSelect), 100);
            }
            
            row.querySelectorAll('input, select').forEach(input => {
                input.addEventListener('input', actualizarEventosJson);
                input.addEventListener('change', actualizarEventosJson);
                input.addEventListener('input', () => {
                    if (typeof input.checkValidity === 'function' && input.checkValidity()) {
                        input.classList.remove('is-invalid');
                    }
                });
            });
            container.appendChild(row);
        }

        function toIsoDate(value) {
            if (!value) return '';
            if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return value;
            const timestamp = Date.parse(value);
            if (!isNaN(timestamp)) {
                const date = new Date(timestamp);
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }
            return '';
        }

        function cargarEventoRows() {
            const json = document.getElementById('calendarEventsJson').value;
            let eventos = [];
            try {
                eventos = JSON.parse(json) || [];
            } catch (e) {
                eventos = [];
            }
            if (!eventos.length) {
                agregarEventoRow();
                return;
            }
            document.getElementById('eventRows').innerHTML = '';
            eventos.forEach(evento => {
                const eventoData = {
                    tipo: evento.tipo || '',
                    fecha: toIsoDate(evento.fecha),
                    hora: evento.hora || '',
                    titulo: evento.titulo || '',
                    modalidad: evento.modalidad || ''
                };
                crearEventoRow(eventoData);
            });
        }

        function validarEventos() {
            let valid = true;
            document.querySelectorAll('.event-row').forEach(row => {
                const fecha = row.querySelector('.event-fecha');
                const hora = row.querySelector('.event-hora');
                const titulo = row.querySelector('.event-titulo');

                [fecha, hora, titulo].forEach(input => {
                    if (!input.checkValidity()) {
                        input.classList.add('is-invalid');
                        valid = false;
                    }
                });
            });
            return valid;
        }

        function validarFormConfiguracion(event) {
            const form = document.getElementById('formMasterClass');
            if (!form) {
                return true;
            }

            if (modoGuardadoConfig === 'eventos') {
                if (!validarEventos()) {
                    event.preventDefault();
                    event.stopPropagation();
                    return false;
                }
                actualizarEventosJson();
                return true;
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                form.classList.add('was-validated');
                return false;
            }
            actualizarEventosJson();
            return true;
        }

        function agregarEventoRow() {
            crearEventoRow();
            actualizarEventosJson();
        }

        // Version enriquecida del editor de eventos.
        function obtenerCursosEventosCatalogo() {
            const cursosData = document.getElementById('cursosDataJson');
            if (!cursosData || !cursosData.value) return [];
            try {
                return JSON.parse(cursosData.value) || [];
            } catch (e) {
                console.error('No se pudo leer el catalogo de cursos.', e);
                return [];
            }
        }

        function obtenerNombreCursoPorId(cursoId) {
            const curso = obtenerCursosEventosCatalogo().find((item) => String(item.id) === String(cursoId));
            return curso ? curso.nombre : '';
        }

        function obtenerNombreNivelPorId(cursoId, nivelId) {
            const niveles = nivelesPorCursoCodigo[String(cursoId)] || nivelesPorCursoCodigo[Number(cursoId)] || [];
            const nivel = niveles.find((item) => String(item.id) === String(nivelId));
            return nivel ? nivel.nombre : '';
        }

        function actualizarTituloEventoDesdeCurso(row) {
            const courseSelect = row.querySelector('.event-course-id');
            const levelSelect = row.querySelector('.event-level-id');
            const tituloInput = row.querySelector('.event-titulo');
            if (!courseSelect || !tituloInput) return;

            const courseName = obtenerNombreCursoPorId(courseSelect.value);
            const levelName = levelSelect && levelSelect.value ? obtenerNombreNivelPorId(courseSelect.value, levelSelect.value) : '';

            if (!courseName) {
                tituloInput.value = '';
                return;
            }

            tituloInput.value = levelName ? `${courseName} - Nivel ${levelName}` : courseName;
        }

        function renderEventCourseFields(row, selectedCourseId = '', selectedLevelId = '') {
            const wrapper = row.querySelector('.event-course-wrapper');
            if (!wrapper) return;

            const cursos = obtenerCursosEventosCatalogo();
            wrapper.innerHTML = `
                <div class="col-md-6">
                    <label class="form-label">Curso</label>
                    <select class="form-select event-course-id">
                        <option value="">Seleccione un curso...</option>
                        ${cursos.map(curso => `<option value="${curso.id}" ${String(selectedCourseId) === String(curso.id) ? 'selected' : ''}>${curso.nombre}</option>`).join('')}
                    </select>
                </div>
                <div class="col-md-6 event-level-wrapper"></div>
            `;

            const courseSelect = wrapper.querySelector('.event-course-id');
            const levelWrapper = wrapper.querySelector('.event-level-wrapper');

            const renderLevelSelect = () => {
                const niveles = nivelesPorCursoCodigo[String(courseSelect.value)] || nivelesPorCursoCodigo[Number(courseSelect.value)] || [];
                if (!niveles.length) {
                    levelWrapper.innerHTML = '';
                    actualizarTituloEventoDesdeCurso(row);
                    return;
                }

                levelWrapper.innerHTML = `
                    <label class="form-label">Nivel</label>
                    <select class="form-select event-level-id">
                        <option value="">Seleccione nivel...</option>
                        ${niveles.map(nivel => `<option value="${nivel.id}" ${String(selectedLevelId) === String(nivel.id) ? 'selected' : ''}>${nivel.nombre}</option>`).join('')}
                    </select>
                `;

                const levelSelect = levelWrapper.querySelector('.event-level-id');
                levelSelect.addEventListener('change', () => {
                    actualizarTituloEventoDesdeCurso(row);
                    actualizarEventosJson();
                });

                actualizarTituloEventoDesdeCurso(row);
            };

            courseSelect.addEventListener('change', () => {
                selectedLevelId = '';
                renderLevelSelect();
                actualizarEventosJson();
            });

            renderLevelSelect();
        }

        usarMasterClassEnEvento = function(button) {
            const row = button.closest('.event-row');
            if (!row) return;

            const title = document.querySelector('input[name="masterClassTitle"]');
            const date = document.querySelector('input[name="masterClassDate"]');
            const time = document.querySelector('input[name="masterClassTime"]');
            const modalidad = document.querySelector('input[name="masterClassModalidad"]');
            const zoomLink = document.querySelector('input[name="masterClassZoomLink"]');
            const meetingId = document.querySelector('input[name="masterClassMeetingId"]');
            const meetingPassword = document.querySelector('input[name="masterClassMeetingPassword"]');

            const tipo = row.querySelector('.event-tipo');
            if (tipo) {
                tipo.value = 'masterclass';
                onChangeTipoEvento(tipo);
            }
            if (row.querySelector('.event-fecha') && date) row.querySelector('.event-fecha').value = date.value;
            if (row.querySelector('.event-hora') && time) row.querySelector('.event-hora').value = time.value;
            if (row.querySelector('.event-titulo') && title) row.querySelector('.event-titulo').value = title.value;
            if (row.querySelector('.event-modalidad') && modalidad) row.querySelector('.event-modalidad').value = modalidad.value;
            if (row.querySelector('.event-zoom-link') && zoomLink) row.querySelector('.event-zoom-link').value = zoomLink.value;
            if (row.querySelector('.event-meeting-id') && meetingId) row.querySelector('.event-meeting-id').value = meetingId.value;
            if (row.querySelector('.event-meeting-password') && meetingPassword) row.querySelector('.event-meeting-password').value = meetingPassword.value;

            actualizarEventosJson();
        };

        onChangeTipoEvento = function(select) {
            const row = select.closest('.event-row');
            if (!row) return;

            const tipo = select.value;
            const titleInput = row.querySelector('.event-titulo');
            const courseWrapper = row.querySelector('.event-course-wrapper');
            if (courseWrapper) courseWrapper.innerHTML = '';

            if (tipo === 'masterclass') {
                const masterClassTitle = document.querySelector('input[name="masterClassTitle"]');
                if (masterClassTitle && masterClassTitle.value) {
                    titleInput.value = masterClassTitle.value;
                }
            } else if (tipo === 'curso') {
                renderEventCourseFields(row, row.dataset.courseId || '', row.dataset.levelId || '');
                if (!titleInput.value) {
                    actualizarTituloEventoDesdeCurso(row);
                }
            }

            actualizarEventosJson();
        };

        actualizarEventosJson = function() {
            const rows = document.querySelectorAll('.event-row');
            const eventos = [];
            rows.forEach(row => {
                const tipo = row.querySelector('.event-tipo') ? row.querySelector('.event-tipo').value.trim() : 'evento';
                const fecha = row.querySelector('.event-fecha') ? row.querySelector('.event-fecha').value.trim() : '';
                const hora = row.querySelector('.event-hora') ? row.querySelector('.event-hora').value.trim() : '';
                const titulo = row.querySelector('.event-titulo') ? row.querySelector('.event-titulo').value.trim() : '';
                const modalidad = row.querySelector('.event-modalidad') ? row.querySelector('.event-modalidad').value.trim() : '';
                const courseSelect = row.querySelector('.event-course-id');
                const levelSelect = row.querySelector('.event-level-id');

                if (fecha && hora && titulo) {
                    eventos.push({
                        tipo,
                        fecha,
                        hora,
                        titulo,
                        modalidad,
                        curso_id: courseSelect && courseSelect.value ? Number(courseSelect.value) : null,
                        nivel_id: levelSelect && levelSelect.value ? Number(levelSelect.value) : null,
                        link_zoom: row.querySelector('.event-zoom-link') ? row.querySelector('.event-zoom-link').value.trim() : '',
                        meeting_id: row.querySelector('.event-meeting-id') ? row.querySelector('.event-meeting-id').value.trim() : '',
                        meeting_password: row.querySelector('.event-meeting-password') ? row.querySelector('.event-meeting-password').value.trim() : '',
                        duracion_total: row.querySelector('.event-total-duration') ? row.querySelector('.event-total-duration').value.trim() : '',
                        numero_secciones: row.querySelector('.event-section-count') ? row.querySelector('.event-section-count').value.trim() : '',
                        horas_por_seccion: row.querySelector('.event-hours-per-section') ? row.querySelector('.event-hours-per-section').value.trim() : '',
                        distribucion_fechas: row.querySelector('.event-schedule-distribution') ? row.querySelector('.event-schedule-distribution').value.trim() : '',
                        internal_notes: row.querySelector('.event-internal-notes') ? row.querySelector('.event-internal-notes').value.trim() : ''
                    });
                }
            });
            document.getElementById('calendarEventsJson').value = JSON.stringify(eventos);
        };

        crearEventoRow = function(data = {}) {
            const container = document.getElementById('eventRows');
            const row = document.createElement('div');
            row.className = 'event-row border rounded p-3 mb-3';
            row.dataset.courseId = data.curso_id || '';
            row.dataset.levelId = data.nivel_id || '';

            row.innerHTML = `
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Tipo</label>
                        <select class="form-select event-tipo" onchange="onChangeTipoEvento(this)">
                            <option value="evento" ${!data.tipo || data.tipo === 'evento' ? 'selected' : ''}>Evento</option>
                            <option value="masterclass" ${data.tipo === 'masterclass' ? 'selected' : ''}>Master Class</option>
                            <option value="curso" ${data.tipo === 'curso' ? 'selected' : ''}>Curso</option>
                            <option value="taller" ${data.tipo === 'taller' ? 'selected' : ''}>Taller</option>
                            <option value="webinar" ${data.tipo === 'webinar' ? 'selected' : ''}>Webinar</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha</label>
                        <input type="date" class="form-control event-fecha" value="${data.fecha || ''}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Hora</label>
                        <input type="time" class="form-control event-hora" value="${data.hora || ''}" required>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-primary btn-sm flex-fill" onclick="usarMasterClassEnEvento(this)">Usar Master</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarEventoRow(this)" title="Eliminar">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-12 mt-2 event-course-wrapper"></div>
                    <div class="col-md-12 mt-2">
                        <label class="form-label">Titulo publico</label>
                        <input type="text" class="form-control event-titulo" value="${data.titulo || ''}" required>
                    </div>
                    <div class="col-md-12 mt-2">
                        <label class="form-label">Modalidad</label>
                        <input type="text" class="form-control event-modalidad" value="${data.modalidad || ''}" placeholder="Zoom en vivo">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Liga de Zoom</label>
                        <input type="url" class="form-control event-zoom-link" value="${data.link_zoom || ''}">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">ID de reunion</label>
                        <input type="text" class="form-control event-meeting-id" value="${data.meeting_id || ''}">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Contrasena</label>
                        <input type="text" class="form-control event-meeting-password" value="${data.meeting_password || ''}">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Duracion total (horas)</label>
                        <input type="number" step="0.5" class="form-control event-total-duration" value="${data.duracion_total || ''}">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Numero de secciones</label>
                        <input type="number" class="form-control event-section-count" value="${data.numero_secciones || ''}">
                    </div>
                    <div class="col-md-4 mt-2">
                        <label class="form-label">Horas por seccion</label>
                        <input type="number" step="0.5" class="form-control event-hours-per-section" value="${data.horas_por_seccion || ''}">
                    </div>
                    <div class="col-md-6 mt-2">
                        <label class="form-label">Distribucion por fechas</label>
                        <textarea class="form-control event-schedule-distribution" rows="2">${data.distribucion_fechas || ''}</textarea>
                    </div>
                    <div class="col-md-6 mt-2">
                        <label class="form-label">Notas internas</label>
                        <textarea class="form-control event-internal-notes" rows="2">${data.internal_notes || ''}</textarea>
                    </div>
                </div>
            `;

            row.querySelectorAll('input, select, textarea').forEach(input => {
                input.addEventListener('input', actualizarEventosJson);
                input.addEventListener('change', actualizarEventosJson);
            });

            container.appendChild(row);
            onChangeTipoEvento(row.querySelector('.event-tipo'));
        };

        cargarEventoRows = function() {
            const json = document.getElementById('calendarEventsJson').value;
            let eventos = [];
            try {
                eventos = JSON.parse(json) || [];
            } catch (e) {
                eventos = [];
            }
            document.getElementById('eventRows').innerHTML = '';
            if (!eventos.length) {
                agregarEventoRow();
                return;
            }
            eventos.forEach(evento => {
                crearEventoRow({
                    tipo: evento.tipo || '',
                    fecha: toIsoDate(evento.fecha),
                    hora: evento.hora || '',
                    titulo: evento.titulo || '',
                    modalidad: evento.modalidad || '',
                    curso_id: evento.curso_id || '',
                    nivel_id: evento.nivel_id || '',
                    link_zoom: evento.link_zoom || '',
                    meeting_id: evento.meeting_id || '',
                    meeting_password: evento.meeting_password || '',
                    duracion_total: evento.duracion_total || '',
                    numero_secciones: evento.numero_secciones || '',
                    horas_por_seccion: evento.horas_por_seccion || '',
                    distribucion_fechas: evento.distribucion_fechas || '',
                    internal_notes: evento.internal_notes || ''
                });
            });
            actualizarEventosJson();
        };

        validarEventos = function() {
            let valid = true;
            document.querySelectorAll('.event-row').forEach(row => {
                ['.event-fecha', '.event-hora', '.event-titulo'].forEach((selector) => {
                    const input = row.querySelector(selector);
                    if (input && !input.value.trim()) {
                        input.classList.add('is-invalid');
                        valid = false;
                    }
                });

                const tipo = row.querySelector('.event-tipo') ? row.querySelector('.event-tipo').value : '';
                if (tipo === 'curso') {
                    const courseSelect = row.querySelector('.event-course-id');
                    if (!courseSelect || !courseSelect.value) {
                        if (courseSelect) courseSelect.classList.add('is-invalid');
                        valid = false;
                    }
                }
            });
            return valid;
        };

        function esOfimaticaAdmin(valor) {
            const texto = normalizarTextoAdmin(valor);
            return texto.includes('ofimatica') && texto.includes('copilot');
        }

        function esMasterClassAdmin(valor) {
            const texto = normalizarTextoAdmin(valor);
            return texto.includes('master class') || texto === normalizarTextoAdmin(masterClassCorreoTitulo);
        }

        function aplicarEventoManualSeleccionado() {
            const eventoSelect = document.getElementById('eventoManualSelect');
            if (!eventoSelect || eventoSelect.value === '') return;

            const evento = eventosCorreoManual[Number(eventoSelect.value)];
            if (!evento) return;

            const tipoSelect = document.getElementById('tipoInscripcionSelect');
            if (tipoSelect) {
                const existeOpcion = Array.from(tipoSelect.options).some((option) => option.value === evento.titulo);
                if (!existeOpcion) {
                    const option = document.createElement('option');
                    option.value = evento.titulo;
                    option.textContent = evento.titulo;
                    tipoSelect.appendChild(option);
                }
                tipoSelect.value = evento.titulo;
            }

            const fechaInput = document.querySelector('input[name="fecha_curso"]');
            const horaInput = document.querySelector('input[name="hora_curso"]');
            const linkZoomInput = document.querySelector('input[name="link_zoom"]');
            const meetingIdInput = document.querySelector('input[name="meeting_id"]');
            const meetingPasswordInput = document.querySelector('input[name="meeting_password"]');

            if (fechaInput && evento.fecha) fechaInput.value = evento.fecha;
            if (horaInput && evento.hora) horaInput.value = evento.hora;
            if (linkZoomInput && evento.link_zoom) linkZoomInput.value = evento.link_zoom;
            if (meetingIdInput && evento.meeting_id) meetingIdInput.value = evento.meeting_id;
            if (meetingPasswordInput && evento.meeting_password) meetingPasswordInput.value = evento.meeting_password;

            toggleEmailFields();
        }

        function toggleEmailFields() {
            const tipo = document.getElementById('tipoInscripcionSelect').value;
            const ofimaticaSection = document.getElementById('ofimaticaLevelSection');
            const durationSection = document.getElementById('courseDurationFields');
            if (tipo === 'Ofimática con ayuda de Copilot') {
                ofimaticaSection.style.display = 'block';
                durationSection.style.display = 'block';
            } else {
                ofimaticaSection.style.display = 'none';
                document.getElementById('nivelOfimaticaSelect').value = '';
                if (tipo === 'Master Class: Introducción a la Transformación Digital') {
                    durationSection.style.display = 'none';
                } else {
                    durationSection.style.display = 'block';
                }
            }
        }

        function toggleEmailFields() {
            const tipo = document.getElementById('tipoInscripcionSelect').value;
            const ofimaticaSection = document.getElementById('ofimaticaLevelSection');
            const durationSection = document.getElementById('courseDurationFields');
            if (esOfimaticaAdmin(tipo)) {
                ofimaticaSection.style.display = 'block';
                durationSection.style.display = 'block';
            } else {
                ofimaticaSection.style.display = 'none';
                document.getElementById('nivelOfimaticaSelect').value = '';
                if (esMasterClassAdmin(tipo)) {
                    durationSection.style.display = 'none';
                } else {
                    durationSection.style.display = 'block';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('eventRows')) {
                cargarEventoRows();
            }
            const formConfig = document.getElementById('formMasterClass');
            if (formConfig) {
                formConfig.addEventListener('submit', validarFormConfiguracion);
            }
            if (formConfig) {
                formConfig.querySelectorAll('button.btn-success[type="submit"]').forEach(button => {
                    if (button.textContent.includes('configur')) {
                        button.style.display = 'none';
                    }
                });
            }
            const tipoSelect = document.getElementById('tipoInscripcionSelect');
            if (tipoSelect) {
                tipoSelect.addEventListener('change', toggleEmailFields);
                toggleEmailFields();
            }
            const eventoManualSelect = document.getElementById('eventoManualSelect');
            if (eventoManualSelect) {
                eventoManualSelect.addEventListener('change', aplicarEventoManualSeleccionado);
            }
            const cursoCodigoSelect = document.getElementById('cursoSelect');
            if (cursoCodigoSelect) {
                cursoCodigoSelect.addEventListener('change', () => actualizarNivelesCodigo());
                actualizarNivelesCodigo();
            }
            actualizarPreviewIconoCurso(document.getElementById('cursoIcono')?.value || 'fa-book');

            const reportScopeSelect = document.getElementById('reportScopeSelect');
            const reportModeSelect = document.getElementById('reportModeSelect');
            const reportCoursesSelect = document.getElementById('reportCoursesSelect');
            if (reportScopeSelect) {
                reportScopeSelect.addEventListener('change', updateReportFiltersVisibility);
            }
            if (reportModeSelect) {
                reportModeSelect.addEventListener('change', updateReportFiltersVisibility);
            }
            if (reportCoursesSelect) {
                reportCoursesSelect.addEventListener('change', updateReportFiltersVisibility);
            }
            updateReportFiltersVisibility();
            
            // Event listeners para precios por nivel
            const cursoNivelSelect = document.getElementById('cursoNivelSelect');
            const nivelSelect = document.getElementById('nivelSelect');
            if (cursoNivelSelect) {
                cursoNivelSelect.addEventListener('change', cargarNivelesDisponibles);
                cargarNivelesDisponibles(); // Inicializar
            }
            if (nivelSelect) {
                nivelSelect.addEventListener('change', cargarPrecioNivel);
            }
            
            // Auto-ocultar alertas después de 5 segundos
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);

            // Limpiar parámetros de URL para que el mensaje no persista al recargar
            if (window.location.search) {
                const url = new URL(window.location);
                url.search = '';
                window.history.replaceState({}, document.title, url.pathname + url.hash);
            }
        });
    </script>
</body>
</html>
