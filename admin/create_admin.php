<?php
require_once 'config.php';

$pdo = getDB();
$error = '';
$mensaje = '';

// Si ya existe un administrador, redirigir a login
$stmt = $pdo->query("SELECT COUNT(*) FROM usuarios_admin");
$totalAdmins = $stmt->fetchColumn();
if ($totalAdmins > 0) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $usarPasswordAleatorio = isset($_POST['generar_password']);
    $avatarUrl = null;

    if ($usarPasswordAleatorio) {
        $password = generateRandomPassword(12);
        $confirmPassword = $password;
    }

    if (!$usuario || !$correo || !$nombre) {
        $error = 'Por favor completa todos los campos obligatorios.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif (!$password || !$confirmPassword) {
        $error = 'Ingresa la contraseña o marca generar contraseña aleatoria.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        try {
            if (!empty($_FILES['avatar'])) {
                $avatarUrl = storeAdminAvatar($_FILES['avatar']);
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $roleIds = $pdo->query("SELECT code, id FROM admin_roles")->fetchAll(PDO::FETCH_KEY_PAIR);
            $principalRoleId = isset($roleIds['principal']) ? (int) $roleIds['principal'] : null;
            $stmt = $pdo->prepare("
                INSERT INTO usuarios_admin (
                    usuario, correo, password_hash, nombre, avatar_url, role_id, activo,
                    can_manage_admins, can_manage_settings, can_delete_records, can_manage_reports
                ) VALUES (?, ?, ?, ?, ?, ?, 1, 1, 1, 1, 1)
            ");
            $stmt->execute([$usuario, $correo, $passwordHash, $nombre, $avatarUrl, $principalRoleId]);
            $adminId = $pdo->lastInsertId();

            $resetToken = createAdminResetToken($pdo, $adminId);
            $resetLink = sprintf('%s/admin/reset_password.php?token=%s', rtrim((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'], '/'), urlencode($resetToken));
            $emailHtml = buildAdminPasswordResetEmailHtml([
                'nombre' => $nombre,
                'usuario' => $usuario,
                'correo' => $correo,
            ], $resetLink);
            sendPlatformMail($correo, 'Bienvenido al panel de SmPro - Establece tu contraseña', $emailHtml, null, [], getDefaultSmtpConfig());

            $_SESSION['admin_id'] = $adminId;
            $_SESSION['admin_nombre'] = $nombre;
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) {
                $error = 'El usuario o correo ya existe. Elige otro.';
            } else {
                $error = 'Error al crear el administrador.';
            }
        } catch (Throwable $e) {
            $error = 'Error al crear el administrador: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Administrador</title>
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
                <h4 class="mb-0">Crear administrador</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($mensaje): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="usuario" class="form-label">Usuario</label>
                        <input type="text" class="form-control" id="usuario" name="usuario" value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="avatar" class="form-label">Avatar (opcional)</label>
                        <input type="file" class="form-control" id="avatar" name="avatar" accept="image/png, image/jpeg, image/webp">
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="generar_password" name="generar_password" <?= isset($_POST['generar_password']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="generar_password">Generar contraseña aleatoria</label>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password">
                        <div class="form-text">Deja vacío si deseas generar una contraseña aleatoria.</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirmar contraseña</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                    </div>
                    <button type="submit" class="btn btn-success w-100">Crear administrador</button>
                </form>
            </div>
            <div class="card-footer text-center">
                <a href="login.php">Volver al login</a>
            </div>
        </div>
    </div>
</body>
</html>
