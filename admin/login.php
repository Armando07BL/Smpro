<?php
require_once 'config.php';

if (estaAutenticado()) {
    header('Location: index.php');
    exit;
}

$mostrarCrearAdmin = false;
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios_admin WHERE activo = 1");
    $totalAdmins = $stmt->fetchColumn();
    if ($totalAdmins == 0) {
        $mostrarCrearAdmin = true;
    }
} catch (PDOException $e) {
    $mostrarCrearAdmin = true;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($usuario && $password) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, usuario, password_hash, nombre FROM usuarios_admin WHERE usuario = ? AND activo = 1");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_nombre'] = $user['nombre'] ?? $user['usuario'];
            $pdo->prepare("UPDATE usuarios_admin SET last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    } else {
        $error = 'Complete todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Iniciar Sesión</title>
    <link rel="shortcut icon" href="../img/favicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .login-container { max-width: 400px; margin: 100px auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">Panel de Administración</h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label for="usuario" class="form-label">Usuario</label>
                            <input type="text" class="form-control" id="usuario" name="usuario" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Ingresar</button>
                    </form>
                    <?php if ($mostrarCrearAdmin): ?>
                        <div class="mt-3 text-center">
                            <p class="mb-2">No hay administradores registrados.</p>
                            <a href="create_admin.php" class="btn btn-outline-success">Crear primer administrador</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
