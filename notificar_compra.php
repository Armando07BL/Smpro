<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('America/Mexico_City');
header('Content-Type: application/json');

require_once __DIR__ . '/admin/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit;
}

$nombre         = trim($_POST['nombre']         ?? '');
$correo         = trim($_POST['correo']         ?? '');
$curso          = trim($_POST['curso']          ?? '');
$courseId       = (int) ($_POST['course_id']    ?? 0);
$levelId        = !empty($_POST['level_id']) ? (int) $_POST['level_id'] : null;
$precio         = trim($_POST['precio']         ?? '');
$socioComercial = trim($_POST['socioComercial'] ?? 'Ninguno');
$metodoPago     = trim($_POST['metodoPago']     ?? '');

if (!$nombre || !$correo || !$curso) {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Correo inválido']);
    exit;
}

// ============================================
// CONFIGURACIÓN
// ============================================
$pdo = getDB();
if (!$courseId) {
    $baseCourseName = trim(preg_replace('/\s*-\s*[^-]+$/', '', $curso));
    $stmtCourse = $pdo->prepare("SELECT id FROM cursos WHERE nombre = ? LIMIT 1");
    $stmtCourse->execute([$baseCourseName]);
    $courseId = (int) $stmtCourse->fetchColumn();
}

if ($courseId) {
    try {
        registerCourseLead($pdo, [
            'course_id' => $courseId,
            'level_id' => $levelId,
            'nombre' => $nombre,
            'correo' => $correo,
            'socio_comercial' => $socioComercial,
            'payment_method' => $metodoPago,
            'monto' => $precio,
            'registration_source' => 'web_checkout',
        ]);
    } catch (Throwable $e) {
        error_log('No se pudo guardar el registro del curso: ' . $e->getMessage());
    }
}

$emailAdmin = 'contacto@smpro.mx';
$fecha      = date('d/m/Y H:i:s');

$phpmailerFiles = [
    __DIR__ . '/PHPMailer/src/Exception.php',
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/PHPMailer/src/SMTP.php'
];
foreach ($phpmailerFiles as $file) {
    if (!file_exists($file)) {
        error_log("PHPMailer no encontrado: $file");
        echo json_encode(['status' => 'error', 'message' => 'Error interno: librería de correo no disponible']);
        exit;
    }
}
require $phpmailerFiles[0];
require $phpmailerFiles[1];
require $phpmailerFiles[2];

$smtpConfig = [
    'host'      => 'smtp.hostinger.com',
    'port'      => 465,
    'username'  => 'smpro@smpro.mx',
    'password'  => 'SmPro_#$01_#',
    'fromEmail' => 'smpro@smpro.mx',
    'fromName'  => 'SmPro'
];

function enviarCorreoPHPMailer($destinatario, $asunto, $cuerpoHTML, $fromEmail, $fromName, $replyTo, $smtpConfig) {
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
// NOTIFICACIÓN AL ADMINISTRADOR
// ============================================
$asunto = "💳 Nuevo intento de compra - $curso - $fecha";

$mensaje = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Nuevo Registro de Compra</title>
</head>
<body style='margin:0;padding:0;font-family:Arial,sans-serif;background-color:#f4f4f4;'>
    <table width='100%' cellpadding='0' cellspacing='0' border='0' style='background-color:#f4f4f4;padding:20px 0;'>
        <tr>
            <td align='center'>
                <table width='600' cellpadding='0' cellspacing='0' border='0'
                    style='background-color:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);'>

                    <!-- Header -->
                    <tr>
                        <td style='background:linear-gradient(135deg,#4bc712 0%,#3da110 100%);padding:30px;text-align:center;'>
                            <h1 style='color:#ffffff;margin:0;font-size:24px;'>💳 Nuevo Intento de Compra</h1>
                            <p style='color:#e8f5e9;margin:8px 0 0 0;font-size:14px;'>Registro previo a redirección a Stripe</p>
                        </td>
                    </tr>

                    <!-- Datos del cliente -->
                    <tr>
                        <td style='padding:30px;'>
                            <h2 style='color:#333;font-size:18px;margin:0 0 15px 0;border-bottom:2px solid #4bc712;padding-bottom:8px;'>
                                👤 Datos del Cliente
                            </h2>
                            <table width='100%' cellpadding='8' cellspacing='0' border='0'
                                style='background:#f9f9f9;border-radius:8px;margin-bottom:20px;'>
                                <tr>
                                    <td width='40%' style='color:#666;font-size:14px;'><strong>Nombre:</strong></td>
                                    <td style='color:#333;font-size:14px;'>$nombre</td>
                                </tr>
                                <tr style='background:#f0f0f0;'>
                                    <td style='color:#666;font-size:14px;'><strong>Correo:</strong></td>
                                    <td style='color:#333;font-size:14px;'><a href='mailto:$correo' style='color:#4bc712;'>$correo</a></td>
                                </tr>
                            </table>

                            <h2 style='color:#333;font-size:18px;margin:0 0 15px 0;border-bottom:2px solid #4bc712;padding-bottom:8px;'>
                                📚 Detalles de la Compra
                            </h2>
                            <table width='100%' cellpadding='8' cellspacing='0' border='0'
                                style='background:#f9f9f9;border-radius:8px;margin-bottom:20px;'>
                                <tr>
                                    <td width='40%' style='color:#666;font-size:14px;'><strong>Curso:</strong></td>
                                    <td style='color:#333;font-size:14px;font-weight:bold;'>$curso</td>
                                </tr>
                                <tr style='background:#f0f0f0;'>
                                    <td style='color:#666;font-size:14px;'><strong>Precio:</strong></td>
                                    <td style='color:#4bc712;font-size:16px;font-weight:bold;'>\$$precio MXN</td>
                                </tr>
                                <tr>
                                    <td style='color:#666;font-size:14px;'><strong>Método de pago:</strong></td>
                                    <td style='color:#333;font-size:14px;'>$metodoPago</td>
                                </tr>
                                <tr style='background:#f0f0f0;'>
                                    <td style='color:#666;font-size:14px;'><strong>Socio Comercial:</strong></td>
                                    <td style='color:#333;font-size:14px;font-weight:bold;'>$socioComercial</td>
                                </tr>
                            </table>

                            <table width='100%' cellpadding='12' cellspacing='0' border='0'
                                style='background:#fff3cd;border-radius:8px;border-left:4px solid #ffc107;'>
                                <tr>
                                    <td style='color:#856404;font-size:13px;'>
                                        <strong>⏰ Fecha y hora del registro:</strong> $fecha<br>
                                        <small>El usuario fue redirigido a Stripe para completar el pago.</small>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style='background:#f4f4f4;padding:20px;text-align:center;border-top:2px solid #ddd;'>
                            <p style='color:#888;font-size:12px;margin:0;'>SmPro - Notificación automática de compra</p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
";

$result = enviarCorreoPHPMailer(
    $emailAdmin,
    $asunto,
    $mensaje,
    $smtpConfig['fromEmail'],
    $smtpConfig['fromName'],
    $correo,
    $smtpConfig
);

echo json_encode([
    'status'  => $result['success'] ? 'success' : 'warning',
    'message' => $result['success'] ? 'Notificación enviada' : 'No se pudo enviar la notificación',
    'error'   => $result['success'] ? null : ($result['error'] ?? null),
    'debug'   => $result['debug'] ?? null
]);
?>
