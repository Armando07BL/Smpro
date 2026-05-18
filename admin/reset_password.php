<?php
require_once 'config.php';

$pdo = getDB();
$error = '';
$success = '';
$token = trim($_REQUEST['token'] ?? '');
$admin = $token ? getAdminByPasswordResetToken($pdo, $token) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $admin = $token ? getAdminByPasswordResetToken($pdo, $token) : null;

    if (!$token) {
        $error = 'Token de restablecimiento inválido.';
    } elseif (!$admin) {
        $error = 'El enlace de restablecimiento ya no es válido o ha expirado.';
    } elseif (!$password || !$confirmPassword) {
        $error = 'Por favor ingresa y confirma la nueva contraseña.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE usuarios_admin SET password_hash = ?, password_reset_token = NULL, password_reset_expires_at = NULL, security_alert_token = NULL, security_alert_expires_at = NULL, is_blocked = 0 WHERE id = ?");
        $stmt->execute([$passwordHash, $admin['id']]);
        $success = 'Tu contraseña ha sido restablecida correctamente. Ahora puedes iniciar sesión.';
        $admin = null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña</title>
    <link rel="shortcut icon" href="../img/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .card { max-width: 480px; margin: 60px auto; border-radius: 16px; }
        .card-header { background: #4bc712; color: white; }
        .form-control:focus { box-shadow: 0 0 0 0.2rem rgba(75,199,18,.25); border-color: #4bc712; }
        .btn-success { background: #4bc712; border: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-sm mt-5">
            <div class="card-header text-center">
                <h4 class="mb-0">Restablecer contraseña</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <?php if ($admin): ?>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmar nueva contraseña</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Guardar contraseña</button>
                    </form>
                <?php elseif (!$success): ?>
                    <div class="alert alert-warning">El enlace de restablecimiento no es válido o ya expiró.</div>
                <?php endif; ?>
            </div>
            <div class="card-footer text-center">
                <a href="login.php">Volver al login</a>
            </div>
        </div>
    </div>
</body>
</html>
