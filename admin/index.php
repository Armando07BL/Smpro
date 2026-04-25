<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'config.php';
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
        } else {
            $attemptSend($smtpConfig['port'], PHPMailer::ENCRYPTION_SMTPS);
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

$pdo = getDB();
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

$configPath = __DIR__ . '/../site_config.json';
$siteConfig = [];
if (file_exists($configPath)) {
    $content = file_get_contents($configPath);
    $siteConfig = json_decode($content, true) ?: [];
}
$masterClassConfig = $siteConfig['masterClass'] ?? [];
$calendarEventsConfig = $siteConfig['calendarEvents'] ?? [];

// Procesar eliminación
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $stmt = $pdo->prepare("DELETE FROM codigos WHERE id = ?");
    $stmt->execute([$id]);
    $mensaje = 'Código eliminado correctamente.';
}
// Desasociar socio-curso
if (isset($_GET['desasociar_socio']) && isset($_GET['desasociar_curso']) && is_numeric($_GET['desasociar_socio']) && is_numeric($_GET['desasociar_curso'])) {
    $id_socio = (int)$_GET['desasociar_socio'];
    $id_curso = (int)$_GET['desasociar_curso'];
    $stmt = $pdo->prepare("DELETE FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
    $stmt->execute([$id_socio, $id_curso]);
    $mensaje = 'Asociación socio-curso eliminada correctamente.';
}
// Eliminar relación socio-curso
if (isset($_GET['eliminar_rel_socio']) && isset($_GET['eliminar_rel_curso']) && is_numeric($_GET['eliminar_rel_socio']) && is_numeric($_GET['eliminar_rel_curso'])) {
    $id_socio = (int)$_GET['eliminar_rel_socio'];
    $id_curso = (int)$_GET['eliminar_rel_curso'];
    $stmt = $pdo->prepare("DELETE FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
    $stmt->execute([$id_socio, $id_curso]);
    $mensaje = 'Registro de socio-curso eliminado correctamente.';
}
// Desactivar socio
if (isset($_GET['eliminar_socio']) && is_numeric($_GET['eliminar_socio'])) {
    $id = (int)$_GET['eliminar_socio'];
    $stmt = $pdo->prepare("UPDATE socios SET activo = 0 WHERE id = ?");
    $stmt->execute([$id]);
    $mensaje = 'Socio desactivado correctamente.';
}
// Eliminar socio por completo, junto con sus precios y códigos relacionados
if (isset($_GET['eliminar_socio_completo']) && is_numeric($_GET['eliminar_socio_completo'])) {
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
// Obtener lista de códigos con información relacionada
$stmt = $pdo->query("
    SELECT c.*, s.nombre AS socio, cu.nombre AS curso
    FROM codigos c
    JOIN socios s ON c.id_socio = s.id
    JOIN cursos cu ON c.id_curso = cu.id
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

// Obtener todos los cursos
$cursos = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo, c.precio, c.stripe_link, tc.nombre as tipo_nombre
    FROM cursos c
    JOIN tipos_curso tc ON c.id_tipo = tc.id
    ORDER BY c.id_tipo, c.nombre
")->fetchAll();

// Obtener cursos normales (id_tipo = 1)
$cursosNormales = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo, c.precio, c.stripe_link
    FROM cursos c
    WHERE c.id_tipo = 1 AND c.activo = 1 
    ORDER BY c.nombre
")->fetchAll();

// Obtener cursos por nivel (id_tipo = 2)
$cursosPorNivel = $pdo->query("
    SELECT c.id, c.nombre, c.descripcion, c.icono, c.activo, c.id_tipo, c.precio, c.stripe_link
    FROM cursos c
    WHERE c.id_tipo = 2 AND c.activo = 1 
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
// Obtener relaciones socio-curso con precios y links
$socioCursos = $pdo->query(
    "SELECT sc.*, s.nombre AS socio_nombre, cu.nombre AS curso_nombre
    FROM socio_curso sc
    JOIN socios s ON sc.id_socio = s.id
    JOIN cursos cu ON sc.id_curso = cu.id
    ORDER BY s.nombre, cu.nombre"
)->fetchAll();

// Crear lookup para mostrar precio/link de socio cuando el curso no tiene valor directo
$cursoPrecioPorSocio = [];
foreach ($socioCursos as $rel) {
    if (!isset($cursoPrecioPorSocio[$rel['id_curso']])) {
        $cursoPrecioPorSocio[$rel['id_curso']] = $rel;
    }
}

// Obtener administradores
$administradores = $pdo->query(
    "SELECT id, usuario, nombre, activo FROM usuarios_admin ORDER BY usuario"
)->fetchAll();
// Procesar creación/edición (simplificado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'guardar') {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $codigo = trim($_POST['codigo']);
        $id_socio = (int)$_POST['id_socio'];
        $id_curso = (int)$_POST['id_curso'];
        $precio_especial = $_POST['precio_especial'] !== '' ? $_POST['precio_especial'] : null;
        $stripe_link_codigo = trim($_POST['stripe_link_codigo'] ?? '');
        $stripe_link_codigo = $stripe_link_codigo !== '' ? $stripe_link_codigo : null;
        $fecha_expiracion = !empty($_POST['fecha_expiracion']) ? $_POST['fecha_expiracion'] : null;
        $activo = isset($_POST['activo']) ? 1 : 0;

        // Asegurarse de que exista el precio y link fijo del socio para ese curso
        $stmtValidacion = $pdo->prepare("SELECT 1 FROM socio_curso WHERE id_socio = ? AND id_curso = ?");
        $stmtValidacion->execute([$id_socio, $id_curso]);
        if (!$stmtValidacion->fetch()) {
            $error = 'Antes de crear el código debes asignar un precio y link de Stripe fijo para ese socio y curso en Socios y Precios.';
        } else {
            try {
                if ($id) {
                    if ($codigoTieneStripeLink) {
                        $sql = "UPDATE codigos SET codigo = ?, id_socio = ?, id_curso = ?, precio_especial = ?, fecha_expiracion = ?, activo = ?, stripe_link = ? WHERE id = ?";
                        $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo, $stripe_link_codigo, $id];
                    } else {
                        $sql = "UPDATE codigos SET codigo = ?, id_socio = ?, id_curso = ?, precio_especial = ?, fecha_expiracion = ?, activo = ? WHERE id = ?";
                        $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo, $id];
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $mensaje = 'Código actualizado.';
                } else {
                    if ($codigoTieneStripeLink) {
                        $sql = "INSERT INTO codigos (codigo, id_socio, id_curso, precio_especial, fecha_expiracion, activo, stripe_link) VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo, $stripe_link_codigo];
                    } else {
                        $sql = "INSERT INTO codigos (codigo, id_socio, id_curso, precio_especial, fecha_expiracion, activo) VALUES (?, ?, ?, ?, ?, ?)";
                        $params = [$codigo, $id_socio, $id_curso, $precio_especial, $fecha_expiracion, $activo];
                    }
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
        } else {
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
        $precio = $_POST['precio'] !== '' ? $_POST['precio'] : null;
        $stripe_link = trim($_POST['stripe_link'] ?? '');

        if ($precio === null || $stripe_link === '') {
            $error = 'Ingresa precio y link de Stripe.';
        } else {
            try {
                if ($original_socio_id && $original_curso_id) {
                    $sql = "UPDATE socio_curso SET id_socio = ?, id_curso = ?, precio = ?, stripe_link = ? WHERE id_socio = ? AND id_curso = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso, $precio, $stripe_link, $original_socio_id, $original_curso_id]);
                    $mensaje = 'Precio y link actualizados.';
                } else {
                    $sql = "INSERT INTO socio_curso (id_socio, id_curso, precio, stripe_link) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso, $precio, $stripe_link]);
                    $mensaje = 'Registro de socio-curso agregado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=precios');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_config') {
        $masterClassTitle = trim($_POST['masterClassTitle'] ?? '');
        $masterClassDescription = trim($_POST['masterClassDescription'] ?? '');
        $masterClassDate = trim($_POST['masterClassDate'] ?? '');
        $masterClassTime = trim($_POST['masterClassTime'] ?? '');
        $masterClassDuration = trim($_POST['masterClassDuration'] ?? '');
        $masterClassModalidad = trim($_POST['masterClassModalidad'] ?? '');
        $masterClassZoomLink = trim($_POST['masterClassZoomLink'] ?? '');
        $masterClassMeetingId = trim($_POST['masterClassMeetingId'] ?? '');
        $masterClassMeetingPassword = trim($_POST['masterClassMeetingPassword'] ?? '');
        $calendarEventsJson = trim($_POST['calendarEventsJson'] ?? '');

        if (!$masterClassTitle || !$masterClassDate || !$masterClassTime) {
            $error = 'Ingresa título, fecha y hora de la Master Class.';
        } else {
            $calendarEvents = [];
            if ($calendarEventsJson) {
                $calendarEvents = json_decode($calendarEventsJson, true) ?: [];
            }

            $newConfig = [
                'masterClass' => [
                    'title' => $masterClassTitle,
                    'description' => $masterClassDescription,
                    'date' => $masterClassDate,
                    'time' => $masterClassTime,
                    'duration' => $masterClassDuration,
                    'modalidad' => $masterClassModalidad,
                    'zoom_link' => $masterClassZoomLink,
                    'meeting_id' => $masterClassMeetingId,
                    'meeting_password' => $masterClassMeetingPassword,
                ],
                'calendarEvents' => $calendarEvents,
            ];

            if (file_put_contents($configPath, json_encode($newConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
                $error = 'No se pudo guardar la configuración. Verifica permisos de escritura.';
            } else {
                header('Location: index.php?msg=' . urlencode('Configuración guardada correctamente.') . '&tab=config');
                exit;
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
        } else {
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
        } else {
            try {
                if ($id) {
                    $sql = "UPDATE cursos SET nombre = ?, descripcion = ?, id_tipo = ?, icono = ?, activo = ?, precio = ?, stripe_link = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $descripcion, $id_tipo, $icono, $activo, $curso_precio, $curso_stripe_link, $id]);
                    $mensaje = 'Curso actualizado.';
                } else {
                    $sql = "INSERT INTO cursos (nombre, descripcion, id_tipo, icono, activo, precio, stripe_link) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nombre, $descripcion, $id_tipo, $icono, $activo, $curso_precio, $curso_stripe_link]);
                    $id = $pdo->lastInsertId();
                    $mensaje = 'Curso creado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=cursos');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'eliminar_curso' && !empty($_POST['cursoId'])) {
        $id = (int)$_POST['cursoId'];
        try {
            // Verificar si hay relaciones en socio_curso
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM socio_curso WHERE id_curso = ?");
            $stmtCheck->execute([$id]);
            $countRelaciones = $stmtCheck->fetchColumn();
            
            if ($countRelaciones > 0) {
                // Solo desactivamos si hay relaciones
                $sql = "UPDATE cursos SET activo = 0 WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id]);
                $mensaje = 'Curso desactivado (tiene relaciones activas).';
            } else {
                // Eliminamos si no hay relaciones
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
    } elseif ($_POST['accion'] === 'guardar_precio_nivel') {
        $id_curso = (int)$_POST['id_curso_nivel'];
        $id_nivel = (int)$_POST['id_nivel'];
        $precio = $_POST['precio_nivel'];
        $stripe_link = trim($_POST['stripe_link_nivel'] ?? '');
        $original = $_POST['cursoNivelOriginal'] ?? '';

        if (!$id_curso || !$id_nivel || !$precio || !$stripe_link) {
            $error = 'Completa todos los campos para el precio del nivel.';
        } else {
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
                    $precio_defecto = 0;
                    $link_defecto = '';
                    $sql = "INSERT INTO socio_curso (id_socio, id_curso, precio, stripe_link) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_socio, $id_curso, $precio_defecto, $link_defecto]);
                    $mensaje = 'Socio asociado al curso. Ahora configura el precio y link en la pestaña "Socios y Precios".';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=socios');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'guardar_admin') {
        $id = !empty($_POST['adminId']) ? (int)$_POST['adminId'] : null;
        $usuario = trim($_POST['admin_usuario'] ?? '');
        $nombre = trim($_POST['admin_nombre'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $activo = isset($_POST['admin_activo']) ? 1 : 0;

        if (!$usuario) {
            $error = 'Ingresa usuario.';
        } elseif (!$id && !$password) {
            $error = 'Ingresa contraseña para nuevo administrador.';
        } else {
            try {
                if ($id) {
                    if ($password === '') {
                        // No cambiar contraseña
                        $sql = "UPDATE usuarios_admin SET usuario = ?, nombre = ?, activo = ? WHERE id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$usuario, $nombre, $activo, $id]);
                    } else {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $sql = "UPDATE usuarios_admin SET usuario = ?, nombre = ?, password_hash = ?, activo = ? WHERE id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$usuario, $nombre, $passwordHash, $activo, $id]);
                    }
                    $mensaje = 'Administrador actualizado.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO usuarios_admin (usuario, nombre, password_hash, activo) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$usuario, $nombre, $passwordHash, $activo]);
                    $mensaje = 'Administrador creado.';
                }
                header('Location: index.php?msg=' . urlencode($mensaje) . '&tab=admin');
                exit;
            } catch (PDOException $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['accion'] === 'toggle_admin_activo' && !empty($_POST['adminId'])) {
        $id = (int)$_POST['adminId'];
        $nuevoActivo = isset($_POST['nuevo_activo']) ? 1 : 0;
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
    } elseif ($_POST['accion'] === 'eliminar_admin' && !empty($_POST['adminId'])) {
        $id = (int)$_POST['adminId'];
        if ($id == 1) {
            $error = 'No se puede eliminar el administrador principal.';
        } else {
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
    }
}

// Obtener mensaje de URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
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
        body { padding-top: 20px; background: #f5f5f5; }
        .container { max-width: 1400px; }
        .table-actions i { margin: 0 5px; cursor: pointer; }
        .nav-tabs .nav-link.active { background-color: #4bc712; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-tags text-success"></i> Administración de Códigos</h1>
            <div>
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
        $tabActiva = isset($_GET['tab']) ? $_GET['tab'] : (isset($_GET['msg']) ? 'codigos' : '');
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
                <button class="nav-link <?= ($tabActiva === 'admin') ? 'active' : '' ?>" id="admin-tab" data-bs-toggle="tab" data-bs-target="#administradores" type="button" role="tab">Crear Administradores</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tabActiva === 'config') ? 'active' : '' ?>" id="config-tab" data-bs-toggle="tab" data-bs-target="#configuracion" type="button" role="tab">Contenido / Correos</button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Pestaña Códigos -->
            <div class="tab-pane fade <?= ($tabActiva === '' || $tabActiva === 'codigos') ? 'show active' : '' ?>" id="codigos" role="tabpanel">
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-plus-circle"></i> Crear/Editar Código
                    </div>
                    <div class="card-body">
                        <form method="post" id="formCodigo">
                            <input type="hidden" name="accion" value="guardar">
                            <input type="hidden" name="id" id="codigoId">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Código *</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="codigo" id="codigoInput" required maxlength="50">
                                        <button class="btn btn-outline-secondary" type="button" onclick="generarCodigoAleatorio()"><i class="fas fa-random"></i></button>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Socio *</label>
                                    <select class="form-select" name="id_socio" id="socioSelect" required>
                                        <option value="">Seleccione...</option>
                                        <?php foreach ($socios as $s): ?>
                                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Curso *</label>
                                    <select class="form-select" name="id_curso" id="cursoSelect" required>
                                        <option value="">Seleccione...</option>
                                        <?php foreach ($cursos as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Precio especial (opcional)</label>
                                    <input type="number" step="0.01" class="form-control" name="precio_especial" id="precioEspecial" placeholder="Dejar vacío para usar precio del socio">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Link Stripe</label>
                                    <input type="url" class="form-control" name="stripe_link_codigo" id="stripeLinkCodigo" placeholder="https://buy.stripe.com/...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Fecha expiración</label>
                                    <input type="datetime-local" class="form-control" name="fecha_expiracion" id="fechaExpiracion">
                                </div>
                                <div class="col-md-3 mb-3 d-flex align-items-end">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="activo" id="activoCheck" checked>
                                        <label class="form-check-label" for="activoCheck">Activo</label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                                    <button type="button" class="btn btn-secondary ms-2" onclick="limpiarFormulario()">Cancelar</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <i class="fas fa-list"></i> Listado de Códigos
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Socio</th>
                                    <th>Curso</th>
                                    <th>Precio especial</th>
                                    <th>Link Stripe</th>
                                    <th>Expira</th>
                                    <th>Activo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($codigos as $cod): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cod['codigo']) ?></td>
                                    <td><?= htmlspecialchars($cod['socio']) ?></td>
                                    <td><?= htmlspecialchars($cod['curso']) ?></td>
                                    <td><?= $cod['precio_especial'] ? '$' . number_format($cod['precio_especial'], 2) : '—' ?></td>
                                    <td><?= !empty($cod['stripe_link']) ? '<a href="' . htmlspecialchars($cod['stripe_link']) . '" target="_blank" rel="noopener noreferrer">Ver link</a>' : '—' ?></td>
                                    <td><?= $cod['fecha_expiracion'] ? date('d/m/Y H:i', strtotime($cod['fecha_expiracion'])) : 'Sin expiración' ?></td>
                                    <td><?= $cod['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                    <td class="table-actions">
                                        <i class="fas fa-edit text-primary" onclick="editarCodigo(<?= htmlspecialchars(json_encode($cod)) ?>)"></i>
                                        <a href="?eliminar=<?= $cod['id'] ?>" onclick="return confirm('¿Eliminar código?')"><i class="fas fa-trash text-danger"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pestaña Socios -->
            <div class="tab-pane fade <?= ($tabActiva === 'socios') ? 'show active' : '' ?>" id="socios" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-users"></i> Gestionar Socios
                            </div>
                            <div class="card-body">
                                <form method="post" id="formSocio">
                                    <input type="hidden" name="accion" value="guardar_socio">
                                    <input type="hidden" name="socioId" id="socioId">
                                    <div class="mb-3">
                                        <label class="form-label">Nombre del socio *</label>
                                        <input type="text" class="form-control" name="nombre" id="socioNombre" required maxlength="100">
                                    </div>
                                    <div class="mb-3 form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="activo_socio" id="activoSocioCheck" checked>
                                        <label class="form-check-label" for="activoSocioCheck">Activo</label>
                                    </div>
                                    <div class="mb-3 d-flex gap-2">
                                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                                        <button type="button" class="btn btn-secondary" onclick="limpiarFormularioSocio()">Cancelar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <i class="fas fa-list"></i> Lista de Socios
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Activo</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($todosSocios as $socio): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($socio['nombre']) ?></td>
                                            <td><?= $socio['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                            <td class="table-actions">
                                                <i class="fas fa-edit text-primary" onclick='editarSocio(<?= htmlspecialchars(json_encode($socio)) ?>)'></i>
                                                <a href="?eliminar_socio=<?= $socio['id'] ?>" onclick="return confirm('¿Desactivar este socio?')" title="Desactivar socio"><i class="fas fa-ban text-warning"></i></a>
                                                <a href="?eliminar_socio_completo=<?= $socio['id'] ?>" onclick="return confirm('¿Eliminar este socio por completo? Se eliminarán sus relaciones de precios y códigos asociados.')" title="Eliminar socio"><i class="fas fa-user-slash text-danger"></i></a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nueva sección: Asociar Socio con Curso -->
                <div class="card mb-4 mt-4">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-link"></i> Asociar Socio con Curso
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            Aquí puedes asociar un socio con un curso. Esta asociación permite que el socio pueda vender ese curso específico.
                        </div>
                        <form method="post" id="formAsociarSocioCurso">
                            <input type="hidden" name="accion" value="asociar_socio_curso">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Socio *</label>
                                    <select class="form-select" name="asociar_id_socio" id="asociarSocioSelect" required>
                                        <option value="">Seleccione socio...</option>
                                        <?php foreach ($socios as $s): ?>
                                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Curso *</label>
                                    <select class="form-select" name="asociar_id_curso" id="asociarCursoSelect" required>
                                        <option value="">Seleccione curso...</option>
                                        <?php foreach ($cursos as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-info"><i class="fas fa-plus-circle"></i> Asociar</button>
                        </form>
                    </div>
                </div>

                <!-- Listado Socios y Cursos -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <i class="fas fa-table"></i> Listado Socios y Cursos Asociados
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Socio</th>
                                    <th>Curso</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                // Obtener asociaciones socio-curso básicas (sin precios)
                                $stmtAsociaciones = $pdo->query(
                                    "SELECT DISTINCT sc.id_socio, sc.id_curso, s.nombre AS socio_nombre, cu.nombre AS curso_nombre
                                    FROM socio_curso sc
                                    JOIN socios s ON sc.id_socio = s.id
                                    JOIN cursos cu ON sc.id_curso = cu.id
                                    ORDER BY s.nombre, cu.nombre"
                                );
                                $asociaciones = $stmtAsociaciones->fetchAll();
                                if (empty($asociaciones)): 
                                ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No hay asociaciones. Crea una usando el formulario anterior.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($asociaciones as $asoc): ?>
                                <tr>
                                    <td><?= htmlspecialchars($asoc['socio_nombre']) ?></td>
                                    <td><?= htmlspecialchars($asoc['curso_nombre']) ?></td>
                                    <td class="table-actions">
                                        <a href="?desasociar_socio=<?= $asoc['id_socio'] ?>&desasociar_curso=<?= $asoc['id_curso'] ?>" onclick="return confirm('¿Desasociar este socio del curso?')" title="Desasociar"><i class="fas fa-trash text-danger"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pestaña Cursos -->
            <div class="tab-pane fade <?= ($tabActiva === 'cursos') ? 'show active' : '' ?>" id="cursos" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-book"></i> Crear/Editar Curso
                            </div>
                            <div class="card-body">
                                <form method="post" id="formCurso">
                                    <input type="hidden" name="accion" value="guardar_curso">
                                    <input type="hidden" name="cursoId" id="cursoId">
                                    <div class="mb-3">
                                        <label class="form-label">Nombre del curso *</label>
                                        <input type="text" class="form-control" name="curso_nombre" id="cursoNombre" required maxlength="200">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Descripción</label>
                                        <textarea class="form-control" name="curso_descripcion" id="cursoDescripcion" rows="2" placeholder="Descripción breve del curso"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tipo de curso *</label>
                                        <select class="form-select" name="curso_tipo" id="cursoTipo" required onchange="toggleIconoCurso(); toggleNivelesSection()">
                                            <option value="1">Curso Normal (individual)</option>
                                            <option value="2">Curso por Nivel (Básico, Intermedio, Avanzado)</option>
                                        </select>
                                        <small class="text-muted">Los cursos "por nivel" se mostrarán con selector de nivel en la página pública.</small>
                                    </div>
                                    <div class="mb-3" id="iconoSection">
                                        <label class="form-label">Icono FontAwesome</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i id="iconoPreview" class="fas fa-book"></i></span>
                                            <input type="text" class="form-control" name="curso_icono" id="cursoIcono" placeholder="fa-book" value="fa-book">
                                        </div>
                                        <small class="text-muted">Ejemplos: fa-shield-alt, fa-user-circle, fa-mobile-alt, fa-tools, fa-laptop-code</small>
                                    </div>
                                    <div class="mb-3" id="cursoPrecioSection">
                                        <label class="form-label">Precio normal (MXN)</label>
                                        <input type="number" step="0.01" class="form-control" name="curso_precio" id="cursoPrecio" placeholder="Precio directo del curso">
                                    </div>
                                    <div class="mb-3" id="cursoStripeSection">
                                        <label class="form-label">Link Stripe (curso normal)</label>
                                        <input type="url" class="form-control" name="curso_stripe_link" id="cursoStripeLink" placeholder="https://buy.stripe.com/...">
                                    </div>
                                    <div class="mb-3 form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="curso_activo" id="cursoActivoCheck" checked>
                                        <label class="form-check-label" for="cursoActivoCheck">Activo</label>
                                    </div>
                                    <div class="mb-3 d-flex gap-2">
                                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                                        <button type="button" class="btn btn-secondary" onclick="limpiarFormularioCurso()">Cancelar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sección para gestionar precios por nivel -->
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <i class="fas fa-tags"></i> Precios por Nivel
                            </div>
                            <div class="card-body">
                                <form method="post" id="formPrecioNivel">
                                    <input type="hidden" name="accion" value="guardar_precio_nivel">
                                    <input type="hidden" name="cursoNivelOriginal" id="cursoNivelOriginal">
                                    <div class="mb-3">
                                        <label class="form-label">Curso por Nivel *</label>
                                        <select class="form-select" name="id_curso_nivel" id="cursoNivelSelect" required onchange="cargarNivelesDisponibles()">
                                            <option value="">Seleccione un curso...</option>
                                            <?php foreach ($cursosPorNivel as $cn): ?>
                                                <option value="<?= $cn['id'] ?>"><?= htmlspecialchars($cn['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nivel *</label>
                                        <select class="form-select" name="id_nivel" id="nivelSelect" required>
                                            <option value="">Seleccione nivel...</option>
                                            <?php foreach ($niveles as $n): ?>
                                                <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Precio (MXN) *</label>
                                        <input type="number" step="0.01" class="form-control" name="precio_nivel" id="precioNivelInput" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Link Stripe *</label>
                                        <input type="url" class="form-control" name="stripe_link_nivel" id="stripeLinkNivel" placeholder="https://buy.stripe.com/..." required>
                                    </div>
                                    <div class="mb-3 d-flex gap-2">
                                        <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Guardar Precio</button>
                                        <button type="button" class="btn btn-secondary" onclick="limpiarFormularioPrecioNivel()">Limpiar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cursos Normales -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-list"></i> Cursos Normales
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Icono</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Precio</th>
                                    <th>Stripe</th>
                                    <th>Activo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cursosNormales)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No hay cursos normales. Crea uno usando el formulario.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($cursosNormales as $curso):
                                    // Fallback de precio y link para que aparezcan al editar si no están en la tabla cursos
                                    if ($curso['precio'] === null && isset($cursoPrecioPorSocio[$curso['id']])) {
                                        $curso['precio'] = $cursoPrecioPorSocio[$curso['id']]['precio'];
                                    }
                                    if (empty($curso['stripe_link']) && isset($cursoPrecioPorSocio[$curso['id']])) {
                                        $curso['stripe_link'] = $cursoPrecioPorSocio[$curso['id']]['stripe_link'];
                                    }
                                ?>
                                <tr>
                                    <td><i class="fas <?= htmlspecialchars($curso['icono'] ?? 'fa-book') ?> fa-lg"></i></td>
                                    <td><?= htmlspecialchars($curso['nombre']) ?></td>
                                    <td><?= htmlspecialchars($curso['descripcion'] ?? '—') ?></td>
                                    <td>
                                        <?php if ($curso['precio'] !== null): ?>
                                            <?= '$' . number_format($curso['precio'], 2) ?>
                                        <?php elseif (isset($cursoPrecioPorSocio[$curso['id']])): ?>
                                            <?= '$' . number_format($cursoPrecioPorSocio[$curso['id']]['precio'], 2) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($curso['stripe_link'])): ?>
                                            <a href="<?= htmlspecialchars($curso['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Ver link</a>
                                        <?php elseif (isset($cursoPrecioPorSocio[$curso['id']]) && !empty($cursoPrecioPorSocio[$curso['id']]['stripe_link'])): ?>
                                            <a href="<?= htmlspecialchars($cursoPrecioPorSocio[$curso['id']]['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Ver link</a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $curso['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                    <td class="table-actions">
                                        <i class="fas fa-edit text-primary" onclick="editarCurso(this.dataset.curso)" data-curso="<?= htmlspecialchars(json_encode($curso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este curso?')">
                                            <input type="hidden" name="accion" value="eliminar_curso">
                                            <input type="hidden" name="cursoId" value="<?= $curso['id'] ?>">
                                            <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Cursos por Nivel -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-layer-group"></i> Cursos por Nivel
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Icono</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Precios</th>
                                    <th>Activo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cursosPorNivel)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No hay cursos por nivel. Crea uno usando el formulario.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($cursosPorNivel as $curso): ?>
                                <tr>
                                    <td><i class="fas <?= htmlspecialchars($curso['icono'] ?? 'fa-book') ?> fa-lg"></i></td>
                                    <td><?= htmlspecialchars($curso['nombre']) ?></td>
                                    <td><?= htmlspecialchars($curso['descripcion'] ?? '—') ?></td>
                                    <td>
                                        <?php 
                                        // Mostrar precios por nivel
                                        $preciosCurso = array_filter($preciosPorNivel, function($p) use ($curso) { 
                                            return $p['id_curso'] == $curso['id']; 
                                        });
                                        foreach ($preciosCurso as $pc): ?>
                                            <div class="d-inline-block me-1 mb-1">
                                                <span class="badge bg-success me-1"><?= $pc['nivel_nombre'] ?>: $<?= number_format($pc['precio'], 0) ?></span>
                                                <?php if (!empty($pc['stripe_link'])): ?>
                                                    <a class="badge bg-info text-dark" href="<?= htmlspecialchars($pc['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Link Stripe</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>

                                    </td>
                                    <td><?= $curso['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                    <td class="table-actions">
                                        <i class="fas fa-edit text-primary" onclick="editarCurso(this.dataset.curso)" data-curso="<?= htmlspecialchars(json_encode($curso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                                        <i class="fas fa-tags text-warning" onclick="editarPreciosNivel(<?= $curso['id'] ?>)" title="Editar precios por nivel"></i>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este curso?')">
                                            <input type="hidden" name="accion" value="eliminar_curso">
                                            <input type="hidden" name="cursoId" value="<?= $curso['id'] ?>">
                                            <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pestaña Administradores -->
            <div class="tab-pane fade <?= ($tabActiva === 'admin') ? 'show active' : '' ?>" id="administradores" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-user-plus"></i> Crear Administrador
                            </div>
                            <div class="card-body">
                                <form method="post" id="formAdmin">
                                    <input type="hidden" name="accion" value="guardar_admin">
                                    <input type="hidden" name="adminId" id="adminId">
                                    <div class="mb-3">
                                        <label class="form-label">Usuario *</label>
                                        <input type="text" class="form-control" name="admin_usuario" id="adminUsuario" required maxlength="50">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nombre</label>
                                        <input type="text" class="form-control" name="admin_nombre" id="adminNombre" maxlength="100">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Contraseña <span id="requiredPassword">*</span></label>
                                        <input type="password" class="form-control" name="admin_password" id="adminPassword" required minlength="6">
                                        <small class="text-muted">Mínimo 6 caracteres. Dejar vacío para no cambiar al editar.</small>
                                    </div>
                                    <div class="mb-3 form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="admin_activo" id="adminActivoCheck" checked>
                                        <label class="form-check-label" for="adminActivoCheck">Activo</label>
                                    </div>
                                    <div class="mb-3 d-flex gap-2">
                                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                                        <button type="button" class="btn btn-secondary" onclick="limpiarFormularioAdmin()">Cancelar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <i class="fas fa-users"></i> Administradores
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>Usuario</th>
                                            <th>Nombre</th>
                                            <th>Activo</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($administradores as $admin): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($admin['usuario']) ?></td>
                                            <td><?= htmlspecialchars($admin['nombre'] ?? '—') ?></td>
                                            <td><?= $admin['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                            <td class="table-actions">
                                                <i class="fas fa-edit text-primary" onclick="editarAdmin(this.dataset.admin)" data-admin="<?= htmlspecialchars(json_encode($admin, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                                            <form method="post" style="display:inline; margin-left: 8px;" onsubmit="return confirm('¿Cambiar estado del administrador?')">
                                                <input type="hidden" name="accion" value="toggle_admin_activo">
                                                <input type="hidden" name="adminId" value="<?= $admin['id'] ?>">
                                                <input type="hidden" name="nuevo_activo" value="<?= $admin['activo'] ? '0' : '1' ?>">
                                                <button type="submit" class="btn btn-link text-<?= $admin['activo'] ? 'secondary' : 'success' ?> p-0" title="<?= $admin['activo'] ? 'Desactivar' : 'Activar' ?>">
                                                    <i class="fas <?= $admin['activo'] ? 'fa-toggle-off' : 'fa-toggle-on' ?>"></i>
                                                </button>
                                            </form>
                                            <?php if ($admin['id'] != 1): // No permitir eliminar el admin principal ?>
                                            <form method="post" style="display:inline; margin-left: 8px;" onsubmit="return confirm('¿Eliminar este administrador?')">
                                                <input type="hidden" name="accion" value="eliminar_admin">
                                                <input type="hidden" name="adminId" value="<?= $admin['id'] ?>">
                                                <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i> Eliminar</button>
                                            </form>
                                            <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pestaña Contenido / Correos -->
            <div class="tab-pane fade <?= ($tabActiva === 'config') ? 'show active' : '' ?>" id="configuracion" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-cog"></i> Configuración de Master Class y Calendario
                            </div>
                            <div class="card-body">
                                <form method="post" id="formConfiguracion" class="needs-validation" novalidate>
                                    <input type="hidden" name="accion" value="guardar_config">
                                    <div class="mb-3">
                                        <label class="form-label">Título Master Class *</label>
                                        <input type="text" class="form-control" name="masterClassTitle" value="<?= htmlspecialchars($masterClassConfig['title'] ?? '') ?>" required>
                                        <div class="invalid-feedback">Ingresa un título para la Master Class.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Descripción Master Class</label>
                                        <textarea class="form-control" name="masterClassDescription" rows="3"><?= htmlspecialchars($masterClassConfig['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Fecha Master Class *</label>
                                            <input type="date" class="form-control" name="masterClassDate" value="<?= htmlspecialchars($masterClassConfig['date'] ?? '') ?>" required>
                                            <div class="invalid-feedback">Selecciona la fecha de la Master Class.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Horario Master Class *</label>
                                            <input type="time" class="form-control" name="masterClassTime" value="<?= htmlspecialchars($masterClassConfig['time'] ?? '') ?>" required>
                                            <div class="invalid-feedback">Selecciona la hora de la Master Class.</div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Duración</label>
                                            <input type="text" class="form-control" name="masterClassDuration" value="<?= htmlspecialchars($masterClassConfig['duration'] ?? '') ?>" placeholder="90 minutos">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Modalidad</label>
                                            <input type="text" class="form-control" name="masterClassModalidad" value="<?= htmlspecialchars($masterClassConfig['modalidad'] ?? '') ?>" placeholder="Zoom en vivo">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Link Zoom</label>
                                        <input type="url" class="form-control" name="masterClassZoomLink" value="<?= htmlspecialchars($masterClassConfig['zoom_link'] ?? '') ?>">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">ID de reunión</label>
                                            <input type="text" class="form-control" name="masterClassMeetingId" value="<?= htmlspecialchars($masterClassConfig['meeting_id'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Contraseña de reunión</label>
                                            <input type="text" class="form-control" name="masterClassMeetingPassword" value="<?= htmlspecialchars($masterClassConfig['meeting_password'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Eventos del calendario</label>
                                        <div id="eventRows"></div>
                                        <button type="button" class="btn btn-outline-success btn-sm mt-2" onclick="agregarEventoRow()"><i class="fas fa-plus"></i> Agregar evento</button>
                                        <input type="hidden" id="calendarEventsJson" name="calendarEventsJson" value='<?= htmlspecialchars(json_encode($calendarEventsConfig, JSON_UNESCAPED_UNICODE)) ?>'>
                                    </div>
                                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar configuración</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-envelope"></i> Enviar correo de confirmación manual
                            </div>
                            <div class="card-body">
                                <form method="post" id="formCorreoManual">
                                    <input type="hidden" name="accion" value="enviar_correo_manual">
                                    <div class="mb-3">
                                        <label class="form-label">Nombre completo *</label>
                                        <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Correo electrónico *</label>
                                        <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Curso / Master Class *</label>
                                        <select class="form-select" name="tipo_inscripcion" id="tipoInscripcionSelect" required>
                                            <option value="">Seleccione...</option>
                                            <option value="Master Class: Introducción a la Transformación Digital" <?= (($_POST['tipo_inscripcion'] ?? '') === 'Master Class: Introducción a la Transformación Digital') ? 'selected' : '' ?>>Master Class</option>
                                            <option value="La tecnología y mi ser" <?= (($_POST['tipo_inscripcion'] ?? '') === 'La tecnología y mi ser') ? 'selected' : '' ?>>La tecnología y mi ser</option>
                                            <option value="Tecnología Mobile en la vida cotidiana" <?= (($_POST['tipo_inscripcion'] ?? '') === 'Tecnología Mobile en la vida cotidiana') ? 'selected' : '' ?>>Tecnología Mobile en la vida cotidiana</option>
                                            <option value="Seguridad digital para personas comunes" <?= (($_POST['tipo_inscripcion'] ?? '') === 'Seguridad digital para personas comunes') ? 'selected' : '' ?>>Seguridad digital para personas comunes</option>
                                            <option value="Primeros auxilios en TI para Godínez" <?= (($_POST['tipo_inscripcion'] ?? '') === 'Primeros auxilios en TI para Godínez') ? 'selected' : '' ?>>Primeros auxilios en TI para Godínez</option>
                                            <option value="Ofimática con ayuda de Copilot" <?= (($_POST['tipo_inscripcion'] ?? '') === 'Ofimática con ayuda de Copilot') ? 'selected' : '' ?>>Ofimática con ayuda de Copilot</option>
                                        </select>
                                    </div>
                                    <div class="mb-3" id="ofimaticaLevelSection" style="display: none;">
                                        <label class="form-label">Nivel de Ofimática</label>
                                        <select class="form-select" name="nivel_ofimatica" id="nivelOfimaticaSelect">
                                            <option value="">Seleccione nivel</option>
                                            <option value="Básico" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Básico') ? 'selected' : '' ?>>Básico</option>
                                            <option value="Intermedio" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Intermedio') ? 'selected' : '' ?>>Intermedio</option>
                                            <option value="Avanzado" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Avanzado') ? 'selected' : '' ?>>Avanzado</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Fecha *</label>
                                            <input type="date" class="form-control" name="fecha_curso" value="<?= htmlspecialchars($_POST['fecha_curso'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Hora *</label>
                                            <input type="time" class="form-control" name="hora_curso" value="<?= htmlspecialchars($_POST['hora_curso'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                    <div id="courseDurationFields" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Duración total (horas)</label>
                                                <input type="number" class="form-control" name="duracion_total" min="1" value="<?= htmlspecialchars($_POST['duracion_total'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Número de secciones</label>
                                                <input type="number" class="form-control" name="numero_secciones" min="1" value="<?= htmlspecialchars($_POST['numero_secciones'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Horas por sección</label>
                                                <input type="number" class="form-control" name="horas_por_seccion" min="1" step="0.5" value="<?= htmlspecialchars($_POST['horas_por_seccion'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Link Zoom *</label>
                                        <input type="url" class="form-control" name="link_zoom" value="<?= htmlspecialchars($_POST['link_zoom'] ?? '') ?>" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">ID de reunión *</label>
                                            <input type="text" class="form-control" name="meeting_id" value="<?= htmlspecialchars($_POST['meeting_id'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Contraseña *</label>
                                            <input type="text" class="form-control" name="meeting_password" value="<?= htmlspecialchars($_POST['meeting_password'] ?? '') ?>" required>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-info w-100"><i class="fas fa-paper-plane"></i> Enviar correo</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
            document.getElementById('precioEspecial').value = cod.precio_especial || '';
            document.getElementById('stripeLinkCodigo').value = cod.stripe_link || '';
            document.getElementById('fechaExpiracion').value = cod.fecha_expiracion ? cod.fecha_expiracion.replace(' ', 'T') : '';
            document.getElementById('activoCheck').checked = cod.activo == 1;
        }

        function limpiarFormulario() {
            document.getElementById('codigoId').value = '';
            document.getElementById('formCodigo').reset();
            document.getElementById('activoCheck').checked = true;
        }

        function editarSocioCurso(rel) {
            document.getElementById('socioCursoOriginalSocioId').value = rel.id_socio;
            document.getElementById('socioCursoOriginalCursoId').value = rel.id_curso;
            document.getElementById('socioRelSelect').value = rel.id_socio;
            document.getElementById('cursoRelSelect').value = rel.id_curso;
            document.getElementById('precioRel').value = rel.precio !== null ? rel.precio : '';
            document.getElementById('stripeLinkRel').value = rel.stripe_link || '';
            document.getElementById('socioRelSelect').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioSocioCurso() {
            document.getElementById('socioCursoOriginalSocioId').value = '';
            document.getElementById('socioCursoOriginalCursoId').value = '';
            document.getElementById('formSocioCurso').reset();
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
            document.getElementById('cursoIcono').value = curso.icono || 'fa-book';
            document.getElementById('cursoPrecio').value = curso.precio !== null && curso.precio !== undefined ? curso.precio : '';
            document.getElementById('cursoStripeLink').value = curso.stripe_link || '';
            document.getElementById('cursoActivoCheck').checked = curso.activo == 1;
            
            // Actualizar previsualización del icono
            const iconoPreview = document.getElementById('iconoPreview');
            if (iconoPreview && curso.icono) {
                iconoPreview.className = 'fas ' + curso.icono;
            }
            
            toggleIconoCurso();
            document.getElementById('cursoNombre').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioCurso() {
            document.getElementById('cursoId').value = '';
            document.getElementById('formCurso').reset();
            document.getElementById('cursoActivoCheck').checked = true;
            document.getElementById('cursoIcono').value = 'fa-book';
            document.getElementById('cursoPrecio').value = '';
            document.getElementById('cursoStripeLink').value = '';
            document.getElementById('iconoPreview').className = 'fas fa-book';
            toggleIconoCurso();
        }

        function toggleIconoCurso() {
            const tipo = document.getElementById('cursoTipo').value;
            const iconoSection = document.getElementById('iconoSection');
            const precioSection = document.getElementById('cursoPrecioSection');
            const stripeSection = document.getElementById('cursoStripeSection');
            if (iconoSection) {
                iconoSection.style.display = tipo === '2' ? 'none' : 'block';
            }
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
            document.getElementById('adminNombre').value = admin.nombre || '';
            document.getElementById('adminPassword').value = '';
            document.getElementById('adminActivoCheck').checked = admin.activo == 1;
            document.getElementById('requiredPassword').textContent = '';
            document.getElementById('adminPassword').removeAttribute('required');
            document.getElementById('adminUsuario').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function limpiarFormularioAdmin() {
            document.getElementById('adminId').value = '';
            document.getElementById('formAdmin').reset();
            document.getElementById('adminActivoCheck').checked = true;
            document.getElementById('requiredPassword').textContent = '*';
            document.getElementById('adminPassword').setAttribute('required', 'required');
        }

        // Actualizar previsualización del icono mientras se escribe
        document.getElementById('cursoIcono')?.addEventListener('input', function() {
            const preview = document.getElementById('iconoPreview');
            if (preview && this.value) {
                preview.className = 'fas ' + this.value;
            }
        });

        function actualizarEventosJson() {
            const rows = document.querySelectorAll('.event-row');
            const eventos = [];
            rows.forEach(row => {
                const fecha = row.querySelector('.event-fecha').value.trim();
                const hora = row.querySelector('.event-hora').value.trim();
                const titulo = row.querySelector('.event-titulo').value.trim();
                const modalidad = row.querySelector('.event-modalidad').value.trim();
                if (fecha && hora && titulo) {
                    eventos.push({ fecha, hora, titulo, modalidad });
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
                    <div class="col-md-4">
                        <label class="form-label">Fecha</label>
                        <input type="date" class="form-control event-fecha" value="${data.fecha || ''}" required>
                        <div class="invalid-feedback">Selecciona una fecha válida.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Hora</label>
                        <input type="time" class="form-control event-hora" value="${data.hora || ''}" required>
                        <div class="invalid-feedback">Selecciona una hora válida.</div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" class="btn btn-danger w-100" onclick="eliminarEventoRow(this)">Eliminar</button>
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
            row.querySelectorAll('input').forEach(input => {
                input.addEventListener('input', actualizarEventosJson);
                input.addEventListener('input', () => {
                    if (input.checkValidity()) {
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
            const form = document.getElementById('formConfiguracion');
            if (!form.checkValidity() || !validarEventos()) {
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

        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('eventRows')) {
                cargarEventoRows();
            }
            const formConfig = document.getElementById('formConfiguracion');
            if (formConfig) {
                formConfig.addEventListener('submit', validarFormConfiguracion);
            }
            const tipoSelect = document.getElementById('tipoInscripcionSelect');
            if (tipoSelect) {
                tipoSelect.addEventListener('change', toggleEmailFields);
                toggleEmailFields();
            }
            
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