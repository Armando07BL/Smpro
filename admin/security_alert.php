<?php
require_once 'config.php';

$pdo = getDB();
$token = trim($_GET['token'] ?? '');
$error = '';
$success = '';

if (!$token) {
    $error = 'Token inválido.';
} else {
    $admin = getAdminBySecurityAlertToken($pdo, $token);
    if (!$admin) {
        $error = 'El enlace de seguridad no es válido o ha expirado.';
    } else {
        try {
            blockAdminAndRequirePasswordReset($pdo, $admin['id']);
            $resetToken = createAdminResetToken($pdo, $admin['id']);
            $resetLink = sprintf('%s/admin/reset_password.php?token=%s', rtrim((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'], '/'), urlencode($resetToken));
            $emailHtml = buildAdminPasswordResetEmailHtml([
                'nombre' => $admin['nombre'] ?? $admin['usuario'],
                'usuario' => $admin['usuario'],
                'correo' => $admin['correo'] ?? '',
            ], $resetLink);
            sendPlatformMail($admin['correo'], 'Tu cuenta de administrador ha sido bloqueada', $emailHtml, null, [], getDefaultSmtpConfig());
            $success = 'Tu cuenta ha sido bloqueada y se ha enviado un enlace de restablecimiento de contraseña al correo registrado.';
        } catch (Throwable $e) {
            $error = 'No se pudo procesar la alerta de seguridad: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerta de seguridad</title>
    <link rel="shortcut icon" href="../img/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .card { max-width: 540px; margin: 80px auto; border-radius: 16px; }
        .card-header { background: #d9534f; color: white; }
        .btn-success { background: #4bc712; border: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header text-center">
                <h4 class="mb-0">Alerta de seguridad</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <p>Si tu cuenta fue bloqueada por seguridad, revisa tu correo electrónico y sigue el enlace para establecer una nueva contraseña.</p>
                <p>Si no recibes el correo, solicita ayuda al administrador principal.</p>
            </div>
            <div class="card-footer text-center">
                <a href="login.php" class="btn btn-success">Ir a login</a>
            </div>
        </div>
    </div>
</body>
</html>
