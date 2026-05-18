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
        $stmt = $pdo->prepare("SELECT id, usuario, correo, password_hash, nombre, is_blocked FROM usuarios_admin WHERE (usuario = ? OR correo = ?) AND activo = 1 LIMIT 1");
        $stmt->execute([$usuario, $usuario]);
        $user = $stmt->fetch();
        
        if ($user && !empty($user['is_blocked'])) {
            $error = 'La cuenta está bloqueada. Usa el enlace de restablecimiento de contraseña o contacta al administrador principal.';
        } elseif ($user && password_verify($password, $user['password_hash'])) {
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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f1f5f9;  /* Fondo gris claro profesional */
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 8px 16px rgba(0, 0, 0, 0.04);
            padding: 40px 35px;
            text-align: center;
            transition: transform 0.2s;
        }

        .login-card:hover {
            transform: translateY(-2px);
        }

        .logo {
            display: block;
            margin: 0 auto 30px;
            max-width: 140px;
            height: auto;
            border-radius: 12px;   /* Borde suave, no forzado a círculo */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }

        h2 {
            font-weight: 600;
            font-size: 1.6rem;
            color: #0f172a;
            margin-bottom: 6px;
            letter-spacing: -0.3px;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 28px;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-error::before {
            content: "⚠️";
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 18px;
            text-align: left;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: #334155;
            margin-bottom: 6px;
            letter-spacing: 0.2px;
        }

        .input-field {
            width: 100%;
            padding: 12px 16px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-size: 0.95rem;
            color: #0f172a;
            transition: all 0.25s;
            outline: none;
        }

        .input-field:focus {
            border-color: #3b82f6;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: #0f172a;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            letter-spacing: 0.3px;
            margin-top: 12px;
            transition: background 0.2s, transform 0.1s;
        }

        .btn-login:hover {
            background: #1e293b;
            transform: scale(1.01);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .create-admin-box {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.9rem;
        }

        .btn-outline {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 22px;
            background: transparent;
            border: 1.5px solid #0f172a;
            color: #0f172a;
            border-radius: 30px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.25s;
            font-size: 0.9rem;
        }

        .btn-outline:hover {
            background: #0f172a;
            color: white;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <img src="../img/image1.webp" alt="Logo Administración" class="logo">
        
        <h2>Panel de Administración</h2>
        <p class="subtitle">Ingrese sus credenciales para continuar</p>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="usuario" class="form-label">Usuario o Correo electrónico</label>
                <input type="text" class="input-field" id="usuario" name="usuario" required autofocus>
            </div>
            <div class="form-group">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="input-field" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-login">Ingresar al panel</button>
        </form>

        <?php if ($mostrarCrearAdmin): ?>
            <div class="create-admin-box">
                <p>Aún no hay administradores registrados.</p>
                <a href="create_admin.php" class="btn-outline">Crear primer administrador</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>