<?php
date_default_timezone_set('America/Mexico_City');
header('Content-Type: application/json');

require_once __DIR__ . '/admin/config.php';
require_once __DIR__ . '/admin/site_content.php';

// Activar reporte de errores para depuración (luego se puede desactivar)
error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar en salida, solo log
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit;
}

$nombre   = trim($_POST['nombre'] ?? '');
$correo   = trim($_POST['correo'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$motivo   = trim($_POST['motivo'] ?? '');
$fechaMasterClass = trim($_POST['fecha'] ?? '');
$horarioMasterClass = trim($_POST['horario'] ?? '');

if (!$nombre || !$correo || !$telefono) {
    echo json_encode(['status' => 'error', 'message' => 'Campos obligatorios faltantes']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Correo electrónico inválido']);
    exit;
}

$emailAdmin = 'contacto@smpro.mx';
$configFile = __DIR__ . '/site_config.json';
$pdo = getDB();
$masterClassConfig = getMasterClassContent($pdo, $configFile);
$masterClassTitle = $masterClassConfig['title'] ?? 'Master Class: Primeros auxilios en TI -ver 3';
$linkZoom = $masterClassConfig['zoom_link'] ?? 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1';
$meetingID = $masterClassConfig['meeting_id'] ?? '854 8488 4997';
$meetingPassword = $masterClassConfig['meeting_password'] ?? '302648';
$masterClassDuration = $masterClassConfig['duration'] ?? '90 minutos';
$masterClassModalidad = $masterClassConfig['modalidad'] ?? 'Online vía Zoom';

if (empty($fechaMasterClass)) {
    $fechaMasterClass = $masterClassConfig['date'] ?? '25 de Marzo 2027';
}
if (empty($horarioMasterClass)) {
    $horarioMasterClass = $masterClassConfig['time'] ?? '18:00 - 20:00 hrs';
}

try {
    registerMasterclassLead($pdo, [
        'title' => $masterClassTitle,
        'description' => $masterClassConfig['description'] ?? '',
        'date' => $masterClassConfig['date'] ?? '',
        'time' => $masterClassConfig['time'] ?? '',
        'duration' => $masterClassDuration,
        'modalidad' => $masterClassModalidad,
        'zoom_link' => $linkZoom,
        'meeting_id' => $meetingID,
        'meeting_password' => $meetingPassword,
        'nombre' => $nombre,
        'correo' => $correo,
        'telefono' => $telefono,
        'motivo' => $motivo,
    ]);
    syncMasterclassSiteEvent($pdo);
    try {
        sendPendingEventReminders($pdo);
    } catch (Throwable $automationError) {
        error_log('No se pudieron ejecutar recordatorios automáticos: ' . $automationError->getMessage());
    }
} catch (Throwable $e) {
    error_log('No se pudo guardar el registro de masterclass: ' . $e->getMessage());
}

// ============================================
// Cargar PHPMailer
// ============================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verificar que los archivos existen
$phpmailerFiles = [
    __DIR__ . '/PHPMailer/src/Exception.php',
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/PHPMailer/src/SMTP.php'
];
foreach ($phpmailerFiles as $file) {
    if (!file_exists($file)) {
        error_log("PHPMailer no encontrado: $file");
        echo json_encode(['status' => 'error', 'message' => 'Error interno: Librería de correo no disponible']);
        exit;
    }
}

require $phpmailerFiles[0];
require $phpmailerFiles[1];
require $phpmailerFiles[2];

// ============================================
// CONFIGURACIÓN SMTP HOSTINGER (SSL puerto 465)
// ============================================
$smtpConfig = [
    'host'     => 'smtp.hostinger.com',   // Servidor SMTP de Hostinger
    'port'     => 465,                   // SSL
    'username' => 'smpro@smpro.mx',
    'password' => 'SmPro_#$01_#',
    'fromEmail'=> 'smpro@smpro.mx',
    'fromName' => 'SmPro'
];

// Función para enviar correo con PHPMailer y capturar errores detallados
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
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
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
        // Intentamos primero con SSL en puerto 465
        if (!empty($smtpConfig['port']) && $smtpConfig['port'] == 465) {
            $attemptSend(465, PHPMailer::ENCRYPTION_SMTPS);
        } else {
            $attemptSend($smtpConfig['port'], PHPMailer::ENCRYPTION_SMTPS);
        }

        error_log("Correo enviado a $destinatario correctamente.");
        return ['success' => true, 'debug' => $debugLog];
    } catch (Exception $e) {
        $debugLog .= "[primario] " . $e->getMessage();
        error_log("PHPMailer intento primario falló: " . $e->getMessage());

        // Intentar fallback a STARTTLS en puerto 587 si se estaba usando 465
        if (!empty($smtpConfig['port']) && $smtpConfig['port'] == 465) {
            try {
                $attemptSend(587, PHPMailer::ENCRYPTION_STARTTLS);
                error_log("Correo enviado a $destinatario con fallback STARTTLS a 587.");
                return ['success' => true, 'debug' => $debugLog];
            } catch (Exception $e2) {
                $debugLog .= " [fallback] " . $e2->getMessage();
                error_log("PHPMailer fallback STARTTLS falló: " . $e2->getMessage());
                return ['success' => false, 'error' => $e2->getMessage(), 'debug' => $debugLog];
            }
        }

        return ['success' => false, 'error' => $e->getMessage(), 'debug' => $debugLog];
    }
}

// ============================================
// 1. NOTIFICACIÓN AL ADMINISTRADOR
// ============================================
$asuntoAdmin = 'Nuevo registro ' . $masterClassTitle . ' - ' . date('d/m/Y H:i');
$mensajeAdmin = "<!DOCTYPE html>
<html lang='es'>
<head><meta charset='UTF-8'><title>Nuevo registro Master Class</title></head>
<body style='margin:0;padding:0;font-family:Arial,sans-serif;background:#f4f4f4;'>
    <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f4f4f4;padding:20px 0;'>
        <tr><td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' border='0' style='background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);'>
                <tr><td style='background:#4bc712;color:#000;padding:30px;text-align:center;'>
                    <h1 style='margin:0;font-size:28px;'>Nuevo registro Master Class</h1>
                    <p style='margin:10px 0 0;'>$masterClassTitle</p>
                </td></tr>
                <tr><td style='padding:30px;'>
                    <p>Se ha registrado una nueva persona.</p>
                    <table width='100%' cellpadding='12' style='background:#fff3cd;border-radius:8px;border-left:4px solid #ffc107;'>
                        <tr><td style='color:#856404;'>
                            <strong>Nombre:</strong> $nombre<br>
                            <strong>Correo:</strong> $correo<br>
                            <strong>Teléfono:</strong> $telefono<br>
                            <strong>Motivo:</strong> $motivo<br>
                            <strong>Fecha:</strong> $fechaMasterClass<br>
                            <strong>Horario:</strong> $horarioMasterClass<br>
                            <strong>Registro:</strong> " . date('d/m/Y H:i:s') . "
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td style='background:#f4f4f4;padding:20px;text-align:center;border-top:1px solid #ddd;color:#666;font-size:12px;'>
                    SmPro - Notificación automática
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>";

$resultAdmin = enviarCorreoPHPMailer(
    $emailAdmin,
    $asuntoAdmin,
    $mensajeAdmin,
    $smtpConfig['fromEmail'],
    $smtpConfig['fromName'],
    $correo,
    $smtpConfig
);

// ============================================
// 2. CONFIRMACIÓN AL PARTICIPANTE
// ============================================
$asuntoParticipante = '¡Registro Confirmado! ' . $masterClassTitle . ' - ' . $fechaMasterClass;
$mensajeParticipante = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><title>Confirmación Master Class</title></head>
<body style='margin:0;padding:0;font-family:Arial,sans-serif;background:#f4f4f4;'>
    <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f4f4f4;padding:20px 0;'>
        <tr><td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' border='0' style='background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);'>
                <tr><td style='background:linear-gradient(135deg,#79fdb5ff 0%,#00ff73ff 100%);padding:40px 30px;text-align:center;'>
                    <h1 style='color:#000;margin:0;font-size:28px;'>🎉 ¡Registro Confirmado!</h1>
                    <p style='color:#000;margin:10px 0 0;'>$masterClassTitle</p>
                </td></tr>
                <tr><td style='padding:40px 30px;'>
                    <p>Hola <strong>$nombre</strong>,</p>
                    <p>¡Nos emociona tenerte con nosotros! Tu registro para la Master Class gratuita ha sido confirmado exitosamente.</p>
                    
                    <table width='100%' cellpadding='15' style='background:#f9f9f9;border-left:4px solid #4bc712;border-radius:5px;margin-bottom:25px;'>
                        <tr><td>
                            <h2>📅 Detalles del Evento</h2>
                            <p><strong>📆 Fecha:</strong> $fechaMasterClass</p>
                            <p><strong>🕐 Horario:</strong> $horarioMasterClass</p>
                            <p><strong>⏱️ Duración:</strong> $masterClassDuration</p>
                            <p><strong>💻 Modalidad:</strong> $masterClassModalidad</p>
                        </td></tr>
                    </table>
                    
                    <table width='100%' cellpadding='15' style='background:#f9f9f9;border-radius:5px;margin-bottom:25px;'>
                        <tr><td align='center'>
                            <h2>🔗 Acceso a la Sesión</h2>
                            <p>Haz clic en el botón para unirte:</p>
                            <a href='$linkZoom' style='display:inline-block;background:#4bc712;color:#fff;text-decoration:none;padding:15px 40px;border-radius:25px;font-weight:bold;'>🎥 UNIRME A LA MASTER CLASS</a>
                            <table width='100%' cellpadding='15' style='background:#fff3cd;border-radius:5px;margin-top:20px;'>
                                <tr><td style='text-align:center;'>
                                    <p><strong>📋 Datos de acceso:</strong><br>
                                    <strong>ID de reunión:</strong> $meetingID<br>
                                    <strong>Contraseña:</strong> $meetingPassword</p>
                                </td></tr>
                            </table>
                            <p style='background:#d1ecf1;padding:12px;border-radius:5px;font-size:13px;color:#0c5460;margin-top:15px;'>
                                💡 Te recomendamos unirte 5 minutos antes.
                            </p>
                        </td></tr>
                    </table>
                    
                    <p>Si tienes alguna pregunta, contáctanos:<br>
                    📧 <a href='mailto:contacto@smpro.mx'>contacto@smpro.mx</a><br>
                    📱 <a href='https://wa.me/5215570680668'>WhatsApp</a></p>
                    <p><strong>¡Nos vemos pronto!</strong><br>Equipo SmPro</p>
                </td></tr>
                <tr><td style='background:#f4f4f4;padding:30px;text-align:center;border-top:2px solid #ddd;'>
                    <p style='color:#666;font-size:12px;margin:0;'>SmPro - Soluciones Minimalistas en Proyectos</p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
";

$resultParticipante = enviarCorreoPHPMailer(
    $correo,
    $asuntoParticipante,
    $mensajeParticipante,
    $smtpConfig['fromEmail'],
    'SmPro Master Class',
    'contacto@smpro.mx',
    $smtpConfig
);

// ============================================
// RESPUESTA AL CLIENTE (incluyendo info de depuración si falla)
// ============================================
$response = [
    'status' => 'error',
    'message' => 'No se pudo completar el registro.'
];

if ($resultAdmin['success'] && $resultParticipante['success']) {
    $response = [
        'status' => 'success',
        'message' => 'Registro exitoso. Revisa tu correo para los detalles de acceso.',
        'debug_admin' => $resultAdmin['debug'] ?? '',
        'debug_participante' => $resultParticipante['debug'] ?? ''
    ];
} elseif ($resultAdmin['success']) {
    $response = [
        'status' => 'warning',
        'message' => 'Registro recibido, pero hubo un problema al enviar el correo de confirmación.',
        'debug_admin' => $resultAdmin['debug'] ?? '',
        'debug_participante' => $resultParticipante['debug'] ?? ''
    ];
} else {
    $response = [
        'status' => 'error',
        'message' => 'No se pudo enviar el correo de notificación. Contacta al administrador.',
        'debug_admin' => $resultAdmin['debug'] ?? '',
        'debug_participante' => $resultParticipante['debug'] ?? ''
    ];
}

// Si hay errores, agregar detalles para depuración (puedes quitarlos en producción)
if ($response['status'] !== 'success') {
    $response['admin_error'] = $resultAdmin['error'] ?? '';
    $response['participante_error'] = $resultParticipante['error'] ?? '';
}

echo json_encode($response);
