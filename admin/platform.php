<?php

function tableExists(PDO $pdo, $tableName)
{
    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
    $stmt->execute([$tableName]);
    return (bool) $stmt->fetchColumn();
}

function columnExists(PDO $pdo, $tableName, $columnName)
{
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$tableName}` LIKE ?");
    $stmt->execute([$columnName]);
    return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
}

function addColumnIfMissing(PDO $pdo, $tableName, $columnName, $definition)
{
    if (!columnExists($pdo, $tableName, $columnName)) {
        $pdo->exec("ALTER TABLE `{$tableName}` ADD COLUMN `{$columnName}` {$definition}");
    }
}

function addIndexIfMissing(PDO $pdo, $tableName, $indexName, $definitionSql)
{
    $stmt = $pdo->prepare("SHOW INDEX FROM `{$tableName}` WHERE Key_name = ?");
    $stmt->execute([$indexName]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `{$tableName}` ADD {$definitionSql}");
    }
}

function foreignKeyExists(PDO $pdo, $constraintName)
{
    $stmt = $pdo->prepare("
        SELECT CONSTRAINT_NAME
        FROM information_schema.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND CONSTRAINT_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$constraintName]);
    return (bool) $stmt->fetchColumn();
}

function addForeignKeyIfMissing(PDO $pdo, $tableName, $constraintName, $definitionSql)
{
    if (foreignKeyExists($pdo, $constraintName)) {
        return;
    }

    try {
        $pdo->exec("ALTER TABLE `{$tableName}` ADD CONSTRAINT `{$constraintName}` {$definitionSql}");
    } catch (PDOException $e) {
        error_log(sprintf(
            'No se pudo crear la llave foranea %s en %s: %s',
            $constraintName,
            $tableName,
            $e->getMessage()
        ));
    }
}

function ensurePlatformTables(PDO $pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_roles (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL UNIQUE,
            nombre VARCHAR(100) NOT NULL,
            descripcion VARCHAR(255) NULL,
            can_manage_admins TINYINT(1) NOT NULL DEFAULT 0,
            can_manage_settings TINYINT(1) NOT NULL DEFAULT 0,
            can_delete_records TINYINT(1) NOT NULL DEFAULT 0,
            can_manage_reports TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS masterclass_history (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            event_date DATE NULL,
            event_time TIME NULL,
            duration VARCHAR(100) NULL,
            modalidad VARCHAR(150) NULL,
            zoom_link VARCHAR(500) NULL,
            meeting_id VARCHAR(100) NULL,
            meeting_password VARCHAR(100) NULL,
            created_by INT NULL,
            is_current TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_masterclass_current (is_current),
            INDEX idx_masterclass_date (event_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS masterclass_registrations (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            masterclass_history_id INT NOT NULL,
            nombre VARCHAR(150) NOT NULL,
            correo VARCHAR(190) NOT NULL,
            telefono VARCHAR(50) NOT NULL,
            motivo TEXT NULL,
            attended TINYINT(1) NOT NULL DEFAULT 0,
            attendance_marked_at DATETIME NULL,
            certificate_file VARCHAR(500) NULL,
            certificate_uploaded_at DATETIME NULL,
            certificate_sent_at DATETIME NULL,
            certificate_sent_by INT NULL,
            admin_notes TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_master_reg_history (masterclass_history_id),
            INDEX idx_master_reg_email (correo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS course_registrations (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            level_id INT NULL,
            event_id INT NULL,
            nombre VARCHAR(150) NOT NULL,
            correo VARCHAR(190) NOT NULL,
            telefono VARCHAR(50) NULL,
            socio_comercial VARCHAR(150) NULL,
            payment_method VARCHAR(50) NULL,
            monto DECIMAL(10,2) NULL,
            payment_confirmed TINYINT(1) NOT NULL DEFAULT 0,
            payment_confirmed_at DATETIME NULL,
            attended TINYINT(1) NOT NULL DEFAULT 0,
            attendance_marked_at DATETIME NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            registration_source VARCHAR(50) NOT NULL DEFAULT 'web_checkout',
            confirmation_sent_at DATETIME NULL,
            confirmation_sent_by INT NULL,
            certificate_file VARCHAR(500) NULL,
            certificate_uploaded_at DATETIME NULL,
            certificate_sent_at DATETIME NULL,
            certificate_sent_by INT NULL,
            admin_notes TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_course_reg_course (course_id),
            INDEX idx_course_reg_level (level_id),
            INDEX idx_course_reg_event (event_id),
            INDEX idx_course_reg_status (status),
            INDEX idx_course_reg_payment (payment_confirmed)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS event_reminder_logs (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            registration_type VARCHAR(30) NOT NULL,
            registration_id INT NOT NULL,
            reminder_type VARCHAR(30) NOT NULL,
            event_id INT NOT NULL,
            sent_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_reminder_once (registration_type, registration_id, reminder_type, event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    addColumnIfMissing($pdo, 'usuarios_admin', 'role_id', 'INT NULL AFTER nombre');
    addColumnIfMissing($pdo, 'usuarios_admin', 'can_manage_admins', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER activo');
    addColumnIfMissing($pdo, 'usuarios_admin', 'can_manage_settings', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER can_manage_admins');
    addColumnIfMissing($pdo, 'usuarios_admin', 'can_delete_records', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER can_manage_settings');
    addColumnIfMissing($pdo, 'usuarios_admin', 'can_manage_reports', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER can_delete_records');
    addColumnIfMissing($pdo, 'usuarios_admin', 'correo', 'VARCHAR(190) NULL AFTER nombre');
    addColumnIfMissing($pdo, 'usuarios_admin', 'avatar_url', 'VARCHAR(500) NULL AFTER correo');
    addColumnIfMissing($pdo, 'usuarios_admin', 'is_blocked', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER activo');
    addColumnIfMissing($pdo, 'usuarios_admin', 'created_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER can_manage_reports');
    addColumnIfMissing($pdo, 'usuarios_admin', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    addColumnIfMissing($pdo, 'usuarios_admin', 'last_login_at', 'DATETIME NULL AFTER updated_at');
    addColumnIfMissing($pdo, 'usuarios_admin', 'password_reset_token', 'VARCHAR(255) NULL AFTER last_login_at');
    addColumnIfMissing($pdo, 'usuarios_admin', 'password_reset_expires_at', 'DATETIME NULL AFTER password_reset_token');
    addColumnIfMissing($pdo, 'usuarios_admin', 'security_alert_token', 'VARCHAR(255) NULL AFTER password_reset_expires_at');
    addColumnIfMissing($pdo, 'usuarios_admin', 'security_alert_expires_at', 'DATETIME NULL AFTER security_alert_token');

    addColumnIfMissing($pdo, 'site_events', 'course_id', 'INT NULL AFTER title');
    addColumnIfMissing($pdo, 'site_events', 'level_id', 'INT NULL AFTER course_id');
    addColumnIfMissing($pdo, 'site_events', 'zoom_link', 'VARCHAR(500) NULL AFTER modalidad');
    addColumnIfMissing($pdo, 'site_events', 'meeting_id', 'VARCHAR(100) NULL AFTER zoom_link');
    addColumnIfMissing($pdo, 'site_events', 'meeting_password', 'VARCHAR(100) NULL AFTER meeting_id');
    addColumnIfMissing($pdo, 'site_events', 'total_duration_hours', 'DECIMAL(10,2) NULL AFTER meeting_password');
    addColumnIfMissing($pdo, 'site_events', 'section_count', 'INT NULL AFTER total_duration_hours');
    addColumnIfMissing($pdo, 'site_events', 'hours_per_section', 'DECIMAL(10,2) NULL AFTER section_count');
    addColumnIfMissing($pdo, 'site_events', 'schedule_distribution', 'TEXT NULL AFTER hours_per_section');
    addColumnIfMissing($pdo, 'site_events', 'internal_notes', 'TEXT NULL AFTER schedule_distribution');
    addColumnIfMissing($pdo, 'cursos', 'moodle_course_id', 'INT NULL AFTER stripe_link');
    addColumnIfMissing($pdo, 'course_registrations', 'moodle_user_id', 'INT NULL AFTER confirmation_sent_by');

    addIndexIfMissing($pdo, 'site_events', 'idx_site_events_course', 'INDEX idx_site_events_course (course_id, level_id, event_date)');
    addIndexIfMissing($pdo, 'site_events', 'idx_site_events_level', 'INDEX idx_site_events_level (level_id)');
    addIndexIfMissing($pdo, 'usuarios_admin', 'idx_usuarios_admin_role', 'INDEX idx_usuarios_admin_role (role_id)');
    addIndexIfMissing($pdo, 'usuarios_admin', 'idx_usuarios_admin_correo', 'INDEX idx_usuarios_admin_correo (correo)');
    addIndexIfMissing($pdo, 'usuarios_admin', 'idx_usuarios_admin_password_reset_token', 'INDEX idx_usuarios_admin_password_reset_token (password_reset_token)');
    addIndexIfMissing($pdo, 'usuarios_admin', 'idx_usuarios_admin_security_alert_token', 'INDEX idx_usuarios_admin_security_alert_token (security_alert_token)');
    addIndexIfMissing($pdo, 'cursos', 'idx_cursos_moodle_course_id', 'INDEX idx_cursos_moodle_course_id (moodle_course_id)');
    addIndexIfMissing($pdo, 'course_registrations', 'idx_course_regs_moodle_user_id', 'INDEX idx_course_regs_moodle_user_id (moodle_user_id)');
    addIndexIfMissing($pdo, 'masterclass_registrations', 'idx_master_reg_attended', 'INDEX idx_master_reg_attended (attended)');
    addIndexIfMissing($pdo, 'masterclass_history', 'idx_masterclass_created_by', 'INDEX idx_masterclass_created_by (created_by)');
    addIndexIfMissing($pdo, 'masterclass_registrations', 'idx_master_reg_certificate_sent_by', 'INDEX idx_master_reg_certificate_sent_by (certificate_sent_by)');
    addIndexIfMissing($pdo, 'course_registrations', 'idx_course_reg_confirmation_sent_by', 'INDEX idx_course_reg_confirmation_sent_by (confirmation_sent_by)');
    addIndexIfMissing($pdo, 'course_registrations', 'idx_course_reg_certificate_sent_by', 'INDEX idx_course_reg_certificate_sent_by (certificate_sent_by)');
    addIndexIfMissing($pdo, 'event_reminder_logs', 'idx_event_reminder_event', 'INDEX idx_event_reminder_event (event_id)');

    addForeignKeyIfMissing($pdo, 'usuarios_admin', 'fk_usuarios_admin_role', 'FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'masterclass_history', 'fk_masterclass_history_created_by', 'FOREIGN KEY (created_by) REFERENCES usuarios_admin(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'masterclass_registrations', 'fk_masterclass_registrations_history', 'FOREIGN KEY (masterclass_history_id) REFERENCES masterclass_history(id) ON DELETE CASCADE ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'masterclass_registrations', 'fk_masterclass_registrations_sent_by', 'FOREIGN KEY (certificate_sent_by) REFERENCES usuarios_admin(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'site_events', 'fk_site_events_course', 'FOREIGN KEY (course_id) REFERENCES cursos(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'site_events', 'fk_site_events_level', 'FOREIGN KEY (level_id) REFERENCES niveles(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'course_registrations', 'fk_course_registrations_course', 'FOREIGN KEY (course_id) REFERENCES cursos(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'course_registrations', 'fk_course_registrations_level', 'FOREIGN KEY (level_id) REFERENCES niveles(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'course_registrations', 'fk_course_registrations_event', 'FOREIGN KEY (event_id) REFERENCES site_events(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'course_registrations', 'fk_course_registrations_confirmation_by', 'FOREIGN KEY (confirmation_sent_by) REFERENCES usuarios_admin(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'course_registrations', 'fk_course_registrations_certificate_by', 'FOREIGN KEY (certificate_sent_by) REFERENCES usuarios_admin(id) ON DELETE SET NULL ON UPDATE CASCADE');
    addForeignKeyIfMissing($pdo, 'event_reminder_logs', 'fk_event_reminder_logs_event', 'FOREIGN KEY (event_id) REFERENCES site_events(id) ON DELETE CASCADE ON UPDATE CASCADE');

    syncAdminRoles($pdo);
}

function syncAdminRoles(PDO $pdo)
{
    $roles = [
        [
            'code' => 'principal',
            'nombre' => 'Administrador principal',
            'descripcion' => 'Acceso total al sistema.',
            'can_manage_admins' => 1,
            'can_manage_settings' => 1,
            'can_delete_records' => 1,
            'can_manage_reports' => 1,
        ],
        [
            'code' => 'secundario',
            'nombre' => 'Administrador secundario',
            'descripcion' => 'Operacion con restricciones.',
            'can_manage_admins' => 0,
            'can_manage_settings' => 0,
            'can_delete_records' => 0,
            'can_manage_reports' => 1,
        ],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO admin_roles (
            code, nombre, descripcion, can_manage_admins, can_manage_settings, can_delete_records, can_manage_reports
        ) VALUES (
            :code, :nombre, :descripcion, :can_manage_admins, :can_manage_settings, :can_delete_records, :can_manage_reports
        )
        ON DUPLICATE KEY UPDATE
            nombre = VALUES(nombre),
            descripcion = VALUES(descripcion),
            can_manage_admins = VALUES(can_manage_admins),
            can_manage_settings = VALUES(can_manage_settings),
            can_delete_records = VALUES(can_delete_records),
            can_manage_reports = VALUES(can_manage_reports)
    ");

    foreach ($roles as $role) {
        $stmt->execute($role);
    }

    $roleIds = $pdo->query("SELECT code, id FROM admin_roles")->fetchAll(PDO::FETCH_KEY_PAIR);
    $principalId = isset($roleIds['principal']) ? (int) $roleIds['principal'] : null;
    $secundarioId = isset($roleIds['secundario']) ? (int) $roleIds['secundario'] : null;

    if ($principalId) {
        $pdo->exec("UPDATE usuarios_admin SET role_id = {$principalId} WHERE id = 1");
        $pdo->exec("
            UPDATE usuarios_admin
            SET role_id = {$principalId}, can_manage_admins = 1, can_manage_settings = 1, can_delete_records = 1, can_manage_reports = 1
            WHERE id = 1
        ");
    }
    if ($secundarioId) {
        $pdo->exec("
            UPDATE usuarios_admin
            SET role_id = {$secundarioId},
                can_manage_admins = 0,
                can_manage_settings = 0,
                can_delete_records = 0,
                can_manage_reports = 0
            WHERE id <> 1
        ");
    }
}

function getAdminUserWithPermissions(PDO $pdo, $adminId)
{
    ensurePlatformTables($pdo);

    $stmt = $pdo->prepare("
        SELECT ua.*,
               ar.code AS role_code,
               ar.nombre AS role_name,
               ar.can_manage_admins AS role_can_manage_admins,
               ar.can_manage_settings AS role_can_manage_settings,
               ar.can_delete_records AS role_can_delete_records,
               ar.can_manage_reports AS role_can_manage_reports
        FROM usuarios_admin ua
        LEFT JOIN admin_roles ar ON ar.id = ua.role_id
        WHERE ua.id = ?
        LIMIT 1
    ");
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin) {
        return null;
    }

    if ((int) $admin['id'] === 1) {
        $admin['permissions'] = [
            'manage_admins' => 1,
            'manage_settings' => 1,
            'delete_records' => 1,
            'manage_reports' => 1,
        ];
        $admin['role_code'] = 'principal';
        $admin['role_name'] = 'Administrador principal';
    } else {
        $admin['permissions'] = [
            'manage_admins' => (int) ($admin['role_can_manage_admins'] ?? 0),
            'manage_settings' => (int) ($admin['role_can_manage_settings'] ?? 0),
            'delete_records' => (int) ($admin['role_can_delete_records'] ?? 0),
            'manage_reports' => (int) ($admin['role_can_manage_reports'] ?? 0),
        ];
    }

    return $admin;
}

function findAdminByEmailOrUsername(PDO $pdo, $identifier)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->prepare("SELECT * FROM usuarios_admin WHERE (usuario = ? OR correo = ?) LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function generateRandomPassword($length = 10)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_';
    $password = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

function createAdminResetToken(PDO $pdo, $adminId, $expiresInMinutes = 1440)
{
    $token = bin2hex(random_bytes(24));
    $expiresAt = (new DateTimeImmutable())->modify("+{$expiresInMinutes} minutes")->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("UPDATE usuarios_admin SET password_reset_token = ?, password_reset_expires_at = ? WHERE id = ?");
    $stmt->execute([$token, $expiresAt, $adminId]);
    return $token;
}

function createAdminSecurityAlertToken(PDO $pdo, $adminId, $expiresInMinutes = 1440)
{
    $token = bin2hex(random_bytes(24));
    $expiresAt = (new DateTimeImmutable())->modify("+{$expiresInMinutes} minutes")->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("UPDATE usuarios_admin SET security_alert_token = ?, security_alert_expires_at = ? WHERE id = ?");
    $stmt->execute([$token, $expiresAt, $adminId]);
    return $token;
}

function getAdminAvatarUrl(array $admin)
{
    $path = DEFAULT_ADMIN_AVATAR;
    if (!empty($admin['avatar_url'])) {
        $path = $admin['avatar_url'];
    }

    if (!preg_match('#^(https?://|/)#', $path)) {
        // Normalizar rutas relativas a la raíz del sitio.
        $path = '/' . ltrim($path, '/');
    }

    return htmlspecialchars($path);
}

function storeAdminAvatar(array $file)
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || !empty($file['error'])) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('El avatar debe ser JPG, PNG, WEBP o SVG.');
    }

    $destinationDir = __DIR__ . '/../img/admin_avatars';
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0755, true);
    }

    $fileName = 'admin_avatar_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $targetPath = $destinationDir . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('No se pudo guardar el avatar.');
    }

    return '/img/admin_avatars/' . $fileName;
}

/**
 * Almacena la imagen de un curso
 * @param array $file Archivo subido ($_FILES)
 * @return array ['success' => true/false, 'filename' => 'nombre_archivo', 'url' => '/img/curso_images/...']
 */
function storeCoursImage(array $file)
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || !empty($file['error'])) {
        return ['success' => false, 'error' => 'Archivo no válido o no subido'];
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['success' => false, 'error' => 'Formato no permitido. Use JPG, PNG, WEBP o GIF'];
    }

    // Validar tamaño máximo (5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => 'El archivo excede 5MB'];
    }

    $destinationDir = __DIR__ . '/../img/curso_images';
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0755, true);
    }

    $fileName = 'curso_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $targetPath = $destinationDir . '/' . $fileName;
    
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'No se pudo guardar la imagen'];
    }

    // Construir URL absoluta basada en el host actual cuando sea posible
    $urlPath = '/img/curso_images/' . $fileName;
    $absoluteUrl = $urlPath;
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $absoluteUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . $urlPath;
    }

    return [
        'success' => true,
        'filename' => $fileName,
        'url' => $absoluteUrl
    ];
}

function callMoodleApi(string $function, array $params = [])
{
    if (!defined('MOODLE_SITE_URL') || !defined('MOODLE_API_TOKEN') || MOODLE_API_TOKEN === '') {
        return ['success' => false, 'error' => 'Moodle token no configurado'];
    }

    $baseUrl = rtrim(MOODLE_SITE_URL, '/') . MOODLE_API_PATH;
    $params = array_merge($params, [
        'wstoken' => MOODLE_API_TOKEN,
        'moodlewsrestformat' => 'json',
        'wsfunction' => $function,
    ]);

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $baseUrl);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $params);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
    $response = curl_exec($curl);
    $error = curl_error($curl);
    curl_close($curl);

    if ($response === false) {
        return ['success' => false, 'error' => 'Error de CURL: ' . $error];
    }

    $decoded = json_decode($response, true);
    if ($decoded === null) {
        return ['success' => false, 'error' => 'Respuesta Moodle inválida: ' . $response];
    }

    if (isset($decoded['exception'])) {
        return ['success' => false, 'error' => $decoded['message'] . ' - ' . ($decoded['debuginfo'] ?? '')];
    }

    return ['success' => true, 'data' => $decoded];
}

function syncCourseToMoodle(PDO $pdo, $courseId)
{
    $courseId = (int) $courseId;
    if ($courseId <= 0) {
        return ['success' => false, 'error' => 'Curso inválido'];
    }

    $stmt = $pdo->prepare("SELECT id, nombre, descripcion, id_tipo, precio, stripe_link, moodle_course_id, imagen_url, imagen_archivo FROM cursos WHERE id = ? LIMIT 1");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$course) {
        return ['success' => false, 'error' => 'Curso no encontrado'];
    }

    $summary = trim($course['descripcion'] ?? '') ?: 'Curso creado desde SmPro';
    // Normalizar imagen_url a URL absoluta si viene como ruta relativa
    $imagenUrl = $course['imagen_url'] ?? null;
    if (!empty($imagenUrl) && strpos($imagenUrl, '/') === 0 && !empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $imagenUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . $imagenUrl;
    }
    // Si el curso tiene imagen subida, incrustarla en el summary para que Moodle la muestre (si lo permite)
    if (!empty($imagenUrl)) {
        $safeUrl = htmlspecialchars($imagenUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $summary .= "<br><img src=\"{$safeUrl}\" alt=\"" . htmlspecialchars($course['nombre']) . "\" style=\"max-width:100%;height:auto;\" />";
    }
    $shortname = preg_replace('/[^A-Za-z0-9_-]+/', '-', strtolower($course['nombre']));
    if (strlen($shortname) > 50) {
        $shortname = substr($shortname, 0, 50);
    }

    $payload = [
        'courses[0][fullname]' => $course['nombre'],
        'courses[0][shortname]' => $shortname . '-' . $course['id'],
        'courses[0][categoryid]' => MOODLE_COURSE_CATEGORY_ID,
        'courses[0][summary]' => $summary,
        'courses[0][summaryformat]' => 1,
        'courses[0][visible]' => 1,
        'courses[0][idnumber]' => 'smpro_' . $course['id'],
    ];

    $isUpdate = !empty($course['moodle_course_id']);
    if ($isUpdate) {
        $payload['courses[0][id]'] = $course['moodle_course_id'];
        $result = callMoodleApi('core_course_update_courses', $payload);
    } else {
        $result = callMoodleApi('core_course_create_courses', $payload);
    }

    if (!$result['success']) {
        return $result;
    }

    $data = $result['data'];
    // Si era actualización, Moodle suele devolver booleano; usar el id local si ya existía
    if ($isUpdate) {
        $moodleId = (int) $course['moodle_course_id'];
    } else {
        if (isset($data[0]['id'])) {
            $moodleId = (int) $data[0]['id'];
        } elseif (isset($data['id'])) {
            $moodleId = (int) $data['id'];
        } else {
            return ['success' => false, 'error' => 'No se recibió ID de Moodle'];
        }
    }

    $stmtUpdate = $pdo->prepare('UPDATE cursos SET moodle_course_id = ? WHERE id = ?');
    $stmtUpdate->execute([$moodleId, $courseId]);
    return ['success' => true, 'data' => ['moodle_course_id' => $moodleId]];
}

/**
 * Sincroniza un curso por nivel a Moodle
 * Crea 3 cursos en Moodle (Básico, Intermedio, Avanzado) para el mismo curso
 * @param PDO $pdo Conexión PDO
 * @param int $courseId ID del curso en SmPro (debe ser tipo "por_nivel")
 * @return array ['success' => true/false, 'data' => [...], 'error' => '...']
 */
function syncCourseByLevelToMoodle(PDO $pdo, $courseId)
{
    $courseId = (int) $courseId;
    if ($courseId <= 0) {
        return ['success' => false, 'error' => 'Curso inválido'];
    }

    // Obtener el curso
    $stmt = $pdo->prepare("SELECT id, nombre, descripcion, id_tipo FROM cursos WHERE id = ? LIMIT 1");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$course || $course['id_tipo'] != 2) {
        return ['success' => false, 'error' => 'Curso no encontrado o no es tipo "por nivel"'];
    }

    // Obtener los precios por nivel (que incluyen los niveles disponibles)
    $stmt = $pdo->prepare("
        SELECT cn.id_nivel, cn.moodle_course_id, n.nombre as nivel_nombre
        FROM curso_nivel cn
        JOIN niveles n ON n.id = cn.id_nivel
        WHERE cn.id_curso = ?
        ORDER BY n.orden ASC
    ");
    $stmt->execute([$courseId]);
    $nivelRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($nivelRows)) {
        return ['success' => false, 'error' => 'No hay niveles configurados para este curso'];
    }

    $moodleIds = [];
    $summary = trim($course['descripcion'] ?? '') ?: 'Curso creado desde SmPro';
    $shortname = preg_replace('/[^A-Za-z0-9_-]+/', '-', strtolower($course['nombre']));
    if (strlen($shortname) > 40) {
        $shortname = substr($shortname, 0, 40);
    }

    // Crear o actualizar un curso en Moodle por cada nivel
    foreach ($nivelRows as $row) {
        $nivelId = (int) $row['id_nivel'];
        $nivelNombre = $row['nivel_nombre'];
        $existingMoodleId = (int) ($row['moodle_course_id'] ?? 0);
        
        // Nombre del curso en Moodle: "Nombre del Curso - Nivel (ej: Ofimática - Básico)"
        $fullCourseName = $course['nombre'] . ' - ' . $nivelNombre;
        $courseShortname = $shortname . '-' . strtolower($nivelNombre) . '-' . $course['id'];
        
        $payload = [
            'courses[0][fullname]' => $fullCourseName,
            'courses[0][shortname]' => $courseShortname,
            'courses[0][categoryid]' => MOODLE_COURSE_CATEGORY_ID,
            'courses[0][summary]' => $summary,
            'courses[0][summaryformat]' => 1,
            'courses[0][visible]' => 1,
            'courses[0][idnumber]' => 'smpro_' . $courseId . '_' . $nivelId,
        ];

        if ($existingMoodleId > 0) {
            $payload['courses[0][id]'] = $existingMoodleId;
            $result = callMoodleApi('core_course_update_courses', $payload);
        } else {
            $result = callMoodleApi('core_course_create_courses', $payload);
        }

        if (!$result['success']) {
            return ['success' => false, 'error' => 'Error al crear/actualizar curso nivel ' . $nivelNombre . ': ' . $result['error']];
        }

        $data = $result['data'];
        if (isset($data[0]['id'])) {
            $moodleId = (int) $data[0]['id'];
        } elseif (isset($data['id'])) {
            $moodleId = (int) $data['id'];
        } else {
            return ['success' => false, 'error' => 'No se recibió ID de Moodle para nivel ' . $nivelNombre];
        }

        // Guardar el ID de Moodle en curso_nivel
        $stmtUpdateLevel = $pdo->prepare('UPDATE curso_nivel SET moodle_course_id = ? WHERE id_curso = ? AND id_nivel = ?');
        $stmtUpdateLevel->execute([$moodleId, $courseId, $nivelId]);

        $moodleIds[$nivelNombre] = $moodleId;
    }

    return [
        'success' => true,
        'data' => [
            'curso_id' => $courseId,
            'curso_nombre' => $course['nombre'],
            'moodle_courses' => $moodleIds
        ]
    ];
}

/**
 * Obtiene el ID de Moodle correcto para un registro de curso por nivel
 * @param PDO $pdo Conexión PDO
 * @param int $courseId ID del curso
 * @param int|null $levelId ID del nivel (si aplica)
 * @return int|null ID del curso en Moodle
 */
function getMoodleCourseIdForRegistration(PDO $pdo, $courseId, $levelId = null)
{
    $courseId = (int) $courseId;
    $levelId = $levelId ? (int) $levelId : null;

    // Primero obtener el tipo de curso
    $stmt = $pdo->prepare("SELECT id_tipo FROM cursos WHERE id = ? LIMIT 1");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$course) {
        return null;
    }

    // Si es curso por nivel y hay level_id, buscar el moodle_course_id en curso_nivel
    if ($course['id_tipo'] == 2 && $levelId) {
        $stmt = $pdo->prepare("SELECT moodle_course_id FROM curso_nivel WHERE id_curso = ? AND id_nivel = ? LIMIT 1");
        $stmt->execute([$courseId, $levelId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['moodle_course_id'] : null;
    }

    // Si es curso normal, usar el moodle_course_id del curso
    if ($course['id_tipo'] == 1) {
        $stmt = $pdo->prepare("SELECT moodle_course_id FROM cursos WHERE id = ? LIMIT 1");
        $stmt->execute([$courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['moodle_course_id'] : null;
    }

    return null;
}

function findOrCreateMoodleUser(PDO $pdo, array $registration)
{
    if (MOODLE_API_TOKEN === '') {
        return ['success' => false, 'error' => 'Moodle token no configurado'];
    }

    $nombre = trim((string) ($registration['nombre'] ?? ''));
    $correo = trim((string) ($registration['correo'] ?? ''));
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Correo inválido para Moodle'];
    }

    $username = preg_replace('/[^A-Za-z0-9_.-]/', '_', $correo);
    if (strlen($username) > 100) {
        $username = substr($username, 0, 100);
    }

    $nameParts = preg_split('/\s+/', $nombre, 2, PREG_SPLIT_NO_EMPTY);
    $firstname = $nameParts[0] ?? 'Estudiante';
    $lastname = $nameParts[1] ?? 'SmPro';

    $payload = [
        'criteria[0][key]' => 'email',
        'criteria[0][value]' => $correo,
    ];
    $searchResult = callMoodleApi('core_user_get_users', $payload);
    if ($searchResult['success'] && !empty($searchResult['data']['users'][0]['id'])) {
        $found = $searchResult['data']['users'][0];
        return ['success' => true, 'moodle_user_id' => (int) $found['id'], 'username' => $found['username'] ?? $username];
    }

    $password = generateRandomPassword(12);
    $createPayload = [
        'users[0][username]' => $username,
        'users[0][password]' => $password,
        'users[0][firstname]' => $firstname,
        'users[0][lastname]' => $lastname,
        'users[0][email]' => $correo,
        'users[0][auth]' => 'manual',
        'users[0][timezone]' => 'America/Mexico_City',
        'users[0][emailstop]' => 0,
        'users[0][preferences][0][type]' => 'auth_forcepasswordchange',
        'users[0][preferences][0][value]' => 1,
    ];

    $createResult = callMoodleApi('core_user_create_users', $createPayload);
    if (!$createResult['success']) {
        return $createResult;
    }
    if (empty($createResult['data'][0]['id'])) {
        return ['success' => false, 'error' => 'No se pudo crear usuario Moodle'];
    }

    return ['success' => true, 'moodle_user_id' => (int) $createResult['data'][0]['id'], 'password' => $password, 'username' => $username];
}

function enrollMoodleStudent(PDO $pdo, array $registration)
{
    if (MOODLE_API_TOKEN === '') {
        return ['success' => false, 'error' => 'Moodle token no configurado'];
    }

    if (empty($registration['moodle_course_id']) || empty($registration['moodle_user_id'])) {
        return ['success' => false, 'error' => 'No se tiene curso o usuario Moodle'];
    }

    $payload = [
        'enrolments[0][roleid]' => 5,
        'enrolments[0][userid]' => $registration['moodle_user_id'],
        'enrolments[0][courseid]' => $registration['moodle_course_id'],
    ];
    $result = callMoodleApi('enrol_manual_enrol_users', $payload);
    if (!$result['success']) {
        return $result;
    }

    return ['success' => true];
}

function buildAdminPasswordResetEmailHtml(array $admin, $resetLink)
{
    $body = "<p>Hola <strong>" . htmlspecialchars($admin['nombre'] ?? $admin['usuario']) . "</strong>,</p>";
    $body .= "<p>Tu cuenta de administrador en el dashboard ha sido creada o actualizada. Usa esta liga para establecer tu contraseña segura y activar el acceso:</p>";
    $body .= "<p style='text-align:center;margin:24px 0;'><a href='" . htmlspecialchars($resetLink) . "' style='background:#0f172a;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:10px;display:inline-block;'>Establecer contraseña</a></p>";
    $body .= "<p>Si no pediste este acceso, ignora este correo y contacta al administrador principal.</p>";
    return buildBaseEmailLayout('Restablece tu contraseña de administrador', 'Usa esta liga para acceder al panel de SmPro', $body);
}

function buildAdminProfileAlertEmailHtml(array $admin, $alertLink)
{
    $body = "<p>Hola <strong>" . htmlspecialchars($admin['nombre'] ?? $admin['usuario']) . "</strong>,</p>";
    $body .= "<p>Hemos detectado cambios en tu perfil de administrador. Si reconoces estos movimientos, no necesitas hacer nada.</p>";
    $body .= "<p>Si NO los reconoces, usa la siguiente liga para bloquear el acceso y restablecer tu contraseña:</p>";
    $body .= "<p style='text-align:center;margin:24px 0;'><a href='" . htmlspecialchars($alertLink) . "' style='background:#d9534f;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:10px;display:inline-block;'>Bloquear cuenta y cambiar contraseña</a></p>";
    $body .= "<p>Una vez bloqueada, deberás establecer una nueva contraseña para volver a entrar al dashboard.</p>";
    return buildBaseEmailLayout('Cambio de perfil detectado', 'Revisa tu cuenta si no reconoces esta actividad', $body);
}

function buildStudentEnrollmentEmailHtml(array $registration, $lmsUrl)
{
    $courseName = htmlspecialchars($registration['course_name'] ?? 'Tu curso');
    $body = "<p>Hola <strong>" . htmlspecialchars($registration['nombre'] ?? '') . "</strong>,</p>";
    $body .= "<p>Tu inscripción ha sido confirmada y tu cuenta de estudiante en el LMS está lista.</p>";
    $body .= "<p><strong>Curso:</strong> " . $courseName . "</p>";
    $body .= "<p>Para ingresar a la plataforma, haz clic en el siguiente botón:</p>";
    $body .= "<p style='text-align:center;margin:24px 0;'><a href='" . htmlspecialchars($lmsUrl) . "' style='background:#4bc712;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:10px;display:inline-block;'>Ir al LMS</a></p>";
    $body .= "<p>Si no pudiste iniciar sesión, usa el enlace de recuperación de contraseña de Moodle o contacta al soporte.</p>";
    return buildBaseEmailLayout('Inscripción confirmada en el LMS', 'Tu acceso al curso está listo', $body);
}

function getAdminByPasswordResetToken(PDO $pdo, $token)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->prepare("SELECT * FROM usuarios_admin WHERE password_reset_token = ? AND password_reset_expires_at >= NOW() LIMIT 1");
    $stmt->execute([$token]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAdminBySecurityAlertToken(PDO $pdo, $token)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->prepare("SELECT * FROM usuarios_admin WHERE security_alert_token = ? AND security_alert_expires_at >= NOW() LIMIT 1");
    $stmt->execute([$token]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function blockAdminAndRequirePasswordReset(PDO $pdo, $adminId)
{
    $stmt = $pdo->prepare("UPDATE usuarios_admin SET is_blocked = 1 WHERE id = ?");
    $stmt->execute([$adminId]);
}

function clearAdminResetTokens(PDO $pdo, $adminId)
{
    $stmt = $pdo->prepare("UPDATE usuarios_admin SET password_reset_token = NULL, password_reset_expires_at = NULL, security_alert_token = NULL, security_alert_expires_at = NULL WHERE id = ?");
    $stmt->execute([$adminId]);
}

function syncCourseRegistrationToMoodle(PDO $pdo, $registrationId)
{
    $registrationId = (int) $registrationId;
    if ($registrationId <= 0) {
        return ['success' => false, 'error' => 'Registro inválido'];
    }

    $stmt = $pdo->prepare("SELECT cr.*, c.id_tipo, c.nombre AS course_name FROM course_registrations cr JOIN cursos c ON c.id = cr.course_id WHERE cr.id = ? LIMIT 1");
    $stmt->execute([$registrationId]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$registration) {
        return ['success' => false, 'error' => 'Registro no encontrado'];
    }

    // Obtener el ID correcto de Moodle basado en el tipo de curso y nivel
    $moodleCourseId = getMoodleCourseIdForRegistration($pdo, $registration['course_id'], $registration['level_id']);
    if (empty($moodleCourseId)) {
        return ['success' => false, 'error' => 'El curso no está sincronizado con Moodle'];
    }

    $userResult = findOrCreateMoodleUser($pdo, $registration);
    if (!$userResult['success']) {
        return $userResult;
    }

    $moodleUserId = $userResult['moodle_user_id'];
    $moodlePassword = $userResult['password'] ?? null;
    $moodleUsername = $userResult['username'] ?? ($registration['correo'] ?? null);

    // Guardar tanto moodle_user_id como moodle_course_id
    $stmtUpdate = $pdo->prepare('UPDATE course_registrations SET moodle_user_id = ?, moodle_course_id = ? WHERE id = ?');
    $stmtUpdate->execute([$moodleUserId, $moodleCourseId, $registrationId]);

    $enrollResult = enrollMoodleStudent($pdo, array_merge($registration, [
        'moodle_user_id' => $moodleUserId,
        'moodle_course_id' => $moodleCourseId
    ]));
    if (!$enrollResult['success']) {
        return $enrollResult;
    }

    $response = ['success' => true, 'moodle_user_id' => $moodleUserId, 'course_name' => $registration['course_name'] ?? 'Curso', 'username' => $moodleUsername];
    if ($moodlePassword !== null) {
        $response['password'] = $moodlePassword;
    }
    return $response;
}

function adminCan($adminUser, $permissionKey)
{
    return !empty($adminUser['permissions'][$permissionKey]);
}

function ensureMasterclassHistorySnapshot(PDO $pdo, array $data, $adminId = null)
{
    ensurePlatformTables($pdo);

    $stmt = $pdo->query("
        SELECT *
        FROM masterclass_history
        WHERE is_current = 1
        ORDER BY id DESC
        LIMIT 1
    ");
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    $trackedFields = ['title', 'event_date', 'event_time'];
    $newValues = [
        'title' => trim((string) ($data['title'] ?? '')),
        'description' => trim((string) ($data['description'] ?? '')),
        'event_date' => trim((string) ($data['date'] ?? '')) ?: null,
        'event_time' => trim((string) ($data['time'] ?? '')) ?: null,
        'duration' => trim((string) ($data['duration'] ?? '')) ?: null,
        'modalidad' => trim((string) ($data['modalidad'] ?? '')) ?: null,
        'zoom_link' => trim((string) ($data['zoom_link'] ?? '')) ?: null,
        'meeting_id' => trim((string) ($data['meeting_id'] ?? '')) ?: null,
        'meeting_password' => trim((string) ($data['meeting_password'] ?? '')) ?: null,
    ];

    $needsNewSnapshot = !$current;
    if ($current) {
        foreach ($trackedFields as $field) {
            if ((string) ($current[$field] ?? '') !== (string) ($newValues[$field] ?? '')) {
                $needsNewSnapshot = true;
                break;
            }
        }
    }

    if ($needsNewSnapshot) {
        $pdo->exec("UPDATE masterclass_history SET is_current = 0 WHERE is_current = 1");
        $stmtInsert = $pdo->prepare("
            INSERT INTO masterclass_history (
                title, description, event_date, event_time, duration, modalidad,
                zoom_link, meeting_id, meeting_password, created_by, is_current
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmtInsert->execute([
            $newValues['title'],
            $newValues['description'],
            $newValues['event_date'],
            $newValues['event_time'],
            $newValues['duration'],
            $newValues['modalidad'],
            $newValues['zoom_link'],
            $newValues['meeting_id'],
            $newValues['meeting_password'],
            $adminId,
        ]);
        return (int) $pdo->lastInsertId();
    }

    $stmtUpdate = $pdo->prepare("
        UPDATE masterclass_history
        SET description = ?, duration = ?, modalidad = ?, zoom_link = ?, meeting_id = ?, meeting_password = ?, created_by = ?
        WHERE id = ?
    ");
    $stmtUpdate->execute([
        $newValues['description'],
        $newValues['duration'],
        $newValues['modalidad'],
        $newValues['zoom_link'],
        $newValues['meeting_id'],
        $newValues['meeting_password'],
        $adminId,
        $current['id'],
    ]);

    return (int) $current['id'];
}

function getCurrentMasterclassHistoryId(PDO $pdo)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->query("SELECT id FROM masterclass_history WHERE is_current = 1 ORDER BY id DESC LIMIT 1");
    $historyId = $stmt->fetchColumn();
    return $historyId ? (int) $historyId : null;
}

function getMasterclassHistorySummary(PDO $pdo)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->query("
        SELECT mh.*,
               COUNT(mr.id) AS registrados,
               SUM(CASE WHEN mr.attended = 1 THEN 1 ELSE 0 END) AS asistentes,
               SUM(CASE WHEN mr.certificate_sent_at IS NOT NULL THEN 1 ELSE 0 END) AS certificados_enviados
        FROM masterclass_history mh
        LEFT JOIN masterclass_registrations mr ON mr.masterclass_history_id = mh.id
        GROUP BY mh.id
        ORDER BY mh.created_at DESC, mh.id DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function registerMasterclassLead(PDO $pdo, array $payload)
{
    ensurePlatformTables($pdo);

    $historyId = getCurrentMasterclassHistoryId($pdo);
    if (!$historyId) {
        $historyId = ensureMasterclassHistorySnapshot($pdo, $payload, null);
    }

    $stmt = $pdo->prepare("
        INSERT INTO masterclass_registrations (
            masterclass_history_id, nombre, correo, telefono, motivo
        ) VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $historyId,
        trim((string) ($payload['nombre'] ?? '')),
        trim((string) ($payload['correo'] ?? '')),
        trim((string) ($payload['telefono'] ?? '')),
        trim((string) ($payload['motivo'] ?? '')) ?: null,
    ]);

    return (int) $pdo->lastInsertId();
}

function eventRowToPublicArray(array $row)
{
    return [
        'id' => isset($row['id']) ? (int) $row['id'] : null,
        'tipo' => $row['tipo'] ?? 'evento',
        'titulo' => $row['titulo'] ?? '',
        'fecha' => $row['fecha'] ?? '',
        'hora' => $row['hora'] ?? '',
        'modalidad' => $row['modalidad'] ?? '',
        'curso_id' => isset($row['course_id']) && $row['course_id'] !== null ? (int) $row['course_id'] : null,
        'nivel_id' => isset($row['level_id']) && $row['level_id'] !== null ? (int) $row['level_id'] : null,
        'link_zoom' => $row['zoom_link'] ?? '',
        'meeting_id' => $row['meeting_id'] ?? '',
        'meeting_password' => $row['meeting_password'] ?? '',
        'duracion_total' => $row['total_duration_hours'] ?? '',
        'numero_secciones' => $row['section_count'] ?? '',
        'horas_por_seccion' => $row['hours_per_section'] ?? '',
        'distribucion_fechas' => $row['schedule_distribution'] ?? '',
        'internal_notes' => $row['internal_notes'] ?? '',
    ];
}

function getDetailedSiteEvents(PDO $pdo)
{
    ensurePlatformTables($pdo);

    $stmt = $pdo->query("
        SELECT se.id,
               se.event_type,
               se.title,
               se.event_date,
               se.event_time,
               se.modalidad,
               se.course_id,
               se.level_id,
               se.zoom_link,
               se.meeting_id,
               se.meeting_password,
               se.total_duration_hours,
               se.section_count,
               se.hours_per_section,
               se.schedule_distribution,
               se.internal_notes,
               c.nombre AS course_name,
               n.nombre AS level_name
        FROM site_events se
        LEFT JOIN cursos c ON c.id = se.course_id
        LEFT JOIN niveles n ON n.id = se.level_id
        WHERE se.active = 1
        ORDER BY se.sort_order, se.event_date, se.event_time, se.id
    ");

    $rows = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $title = trim((string) $row['title']);
        if ($title === '' && !empty($row['course_name'])) {
            $title = $row['course_name'];
            if (!empty($row['level_name'])) {
                $title .= ' - Nivel ' . $row['level_name'];
            }
        }
        $rows[] = eventRowToPublicArray([
            'id' => $row['id'],
            'tipo' => $row['event_type'],
            'titulo' => $title,
            'fecha' => $row['event_date'],
            'hora' => $row['event_time'] ? substr((string) $row['event_time'], 0, 5) : '',
            'modalidad' => $row['modalidad'],
            'course_id' => $row['course_id'],
            'level_id' => $row['level_id'],
            'zoom_link' => $row['zoom_link'],
            'meeting_id' => $row['meeting_id'],
            'meeting_password' => $row['meeting_password'],
            'total_duration_hours' => $row['total_duration_hours'],
            'section_count' => $row['section_count'],
            'hours_per_section' => $row['hours_per_section'],
            'schedule_distribution' => $row['schedule_distribution'],
            'internal_notes' => $row['internal_notes'],
        ]);
    }

    return $rows;
}

function findNextCourseEvent(PDO $pdo, $courseId, $levelId = null, $createdAt = null)
{
    ensurePlatformTables($pdo);

    $threshold = $createdAt ?: date('Y-m-d H:i:s');
    $params = [$courseId, $threshold];
    $sql = "
        SELECT id, event_date, event_time
        FROM site_events
        WHERE active = 1
          AND event_type = 'curso'
          AND course_id = ?
          AND CONCAT(event_date, ' ', event_time) >= ?
    ";

    if ($levelId) {
        $sql .= " AND level_id = ? ";
        $params[] = $levelId;
    } else {
        $sql .= " AND level_id IS NULL ";
    }

    $sql .= " ORDER BY event_date, event_time, id LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row : null;
}

function assignPendingCourseRegistrations(PDO $pdo, $courseId, $levelId = null)
{
    ensurePlatformTables($pdo);

    $params = [$courseId];
    $sql = "
        SELECT id, created_at
        FROM course_registrations
        WHERE course_id = ?
          AND status = 'pending'
    ";

    if ($levelId) {
        $sql .= " AND level_id = ? ";
        $params[] = $levelId;
    } else {
        $sql .= " AND level_id IS NULL ";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($registrations as $registration) {
        $event = findNextCourseEvent($pdo, $courseId, $levelId, $registration['created_at']);
        if (!$event) {
            continue;
        }

        $stmtUpdate = $pdo->prepare("
            UPDATE course_registrations
            SET event_id = ?, status = 'scheduled', confirmation_sent_at = NULL, confirmation_sent_by = NULL
            WHERE id = ?
        ");
        $stmtUpdate->execute([$event['id'], $registration['id']]);
    }
}

function reassignCourseRegistrationsWithoutEvent(PDO $pdo)
{
    ensurePlatformTables($pdo);

    $stmt = $pdo->query("
        SELECT id, course_id, level_id, created_at
        FROM course_registrations
        WHERE event_id IS NULL
    ");
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($registrations as $registration) {
        $courseId = (int) $registration['course_id'];
        $levelId = !empty($registration['level_id']) ? (int) $registration['level_id'] : null;
        $event = findNextCourseEvent($pdo, $courseId, $levelId, $registration['created_at']);

        $stmtUpdate = $pdo->prepare("
            UPDATE course_registrations
            SET event_id = ?, status = ?, confirmation_sent_at = NULL, confirmation_sent_by = NULL
            WHERE id = ?
        ");
        $stmtUpdate->execute([
            $event['id'] ?? null,
            $event ? 'scheduled' : 'pending',
            $registration['id'],
        ]);
    }
}

function registerCourseLead(PDO $pdo, array $payload)
{
    ensurePlatformTables($pdo);

    $courseId = (int) ($payload['course_id'] ?? 0);
    $levelId = !empty($payload['level_id']) ? (int) $payload['level_id'] : null;
    $nextEvent = findNextCourseEvent($pdo, $courseId, $levelId);
    $status = $nextEvent ? 'scheduled' : 'pending';

    $stmt = $pdo->prepare("
        INSERT INTO course_registrations (
            course_id, level_id, event_id, nombre, correo, telefono, socio_comercial,
            payment_method, monto, status, registration_source
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $courseId,
        $levelId,
        $nextEvent ? $nextEvent['id'] : null,
        trim((string) ($payload['nombre'] ?? '')),
        trim((string) ($payload['correo'] ?? '')),
        trim((string) ($payload['telefono'] ?? '')) ?: null,
        trim((string) ($payload['socio_comercial'] ?? '')) ?: null,
        trim((string) ($payload['payment_method'] ?? '')) ?: null,
        isset($payload['monto']) && $payload['monto'] !== '' ? $payload['monto'] : null,
        $status,
        trim((string) ($payload['registration_source'] ?? 'web_checkout')) ?: 'web_checkout',
    ]);

    return (int) $pdo->lastInsertId();
}

function getCourseRegistrationsSummary(PDO $pdo)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->query("
        SELECT cr.*,
               c.nombre AS course_name,
               n.nombre AS level_name,
               se.title AS event_title,
               se.event_date,
               se.event_time
        FROM course_registrations cr
        JOIN cursos c ON c.id = cr.course_id
        LEFT JOIN niveles n ON n.id = cr.level_id
        LEFT JOIN site_events se ON se.id = cr.event_id
        ORDER BY c.nombre, n.orden, se.event_date, cr.created_at DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCourseConfirmationQueue(PDO $pdo)
{
    ensurePlatformTables($pdo);
    $stmt = $pdo->query("
        SELECT cr.id,
               cr.nombre,
               cr.correo,
               cr.payment_confirmed,
               cr.confirmation_sent_at,
               cr.moodle_user_id,
               c.nombre AS course_name,
               c.moodle_course_id,
               n.nombre AS level_name,
               se.title AS event_title,
               se.event_date,
               se.event_time,
               se.zoom_link,
               se.meeting_id,
               se.meeting_password,
               se.total_duration_hours,
               se.section_count,
               se.hours_per_section,
               se.schedule_distribution
        FROM course_registrations cr
        JOIN cursos c ON c.id = cr.course_id
        LEFT JOIN niveles n ON n.id = cr.level_id
        LEFT JOIN site_events se ON se.id = cr.event_id
        WHERE cr.payment_confirmed = 1
          AND cr.confirmation_sent_at IS NULL
          AND (se.id IS NULL OR se.active = 1)
        ORDER BY cr.created_at ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCertificateDirectory()
{
    $path = dirname(__DIR__) . '/private/certificates';
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
    return $path;
}

function storeUploadedCertificate($fileInfo, $prefix)
{
    if (
        empty($fileInfo['tmp_name']) ||
        !is_uploaded_file($fileInfo['tmp_name']) ||
        !empty($fileInfo['error'])
    ) {
        return null;
    }

    $ext = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
        throw new RuntimeException('El certificado debe ser PDF, PNG o JPG.');
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $prefix);
    $fileName = $safePrefix . '_' . date('Ymd_His') . '.' . $ext;
    $targetPath = getCertificateDirectory() . '/' . $fileName;

    if (!move_uploaded_file($fileInfo['tmp_name'], $targetPath)) {
        throw new RuntimeException('No se pudo guardar el certificado.');
    }

    return 'private/certificates/' . $fileName;
}

function getCertificateAbsolutePath($relativePath)
{
    if (!$relativePath) {
        return null;
    }

    $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim((string) $relativePath, '/\\'));
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . $normalized;
}

function deleteCertificateFile($relativePath)
{
    $absolutePath = getCertificateAbsolutePath($relativePath);
    if ($absolutePath && is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function getDefaultSmtpConfig()
{
    return [
        'host'      => 'smtp.hostinger.com',
        'port'      => 465,
        'username'  => 'smpro@smpro.mx',
        'password'  => 'SmPro_#$01_#',
        'fromEmail' => 'smpro@smpro.mx',
        'fromName'  => 'SmPro',
    ];
}

function ensureMailerLoaded()
{
    if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        return;
    }

    $phpmailerFiles = [
        __DIR__ . '/../PHPMailer/src/Exception.php',
        __DIR__ . '/../PHPMailer/src/PHPMailer.php',
        __DIR__ . '/../PHPMailer/src/SMTP.php',
    ];

    foreach ($phpmailerFiles as $file) {
        if (!file_exists($file)) {
            throw new RuntimeException('PHPMailer no encontrado.');
        }
        require_once $file;
    }
}

function sendPlatformMail($destinatario, $asunto, $cuerpoHTML, $replyTo = null, array $attachments = [], array $smtpConfig = [])
{
    ensureMailerLoaded();

    $smtpConfig = array_merge(getDefaultSmtpConfig(), $smtpConfig);
    $debugLog = '';

    $attemptSend = function ($port, $secure) use ($smtpConfig, $destinatario, $asunto, $cuerpoHTML, $replyTo, $attachments, &$debugLog) {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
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
        $mail->Debugoutput = function ($str) use (&$debugLog) {
            $debugLog .= $str;
        };

        $mail->setFrom($smtpConfig['fromEmail'], $smtpConfig['fromName']);
        $mail->addAddress($destinatario);
        if ($replyTo) {
            $mail->addReplyTo($replyTo);
        }

        foreach ($attachments as $attachment) {
            if (empty($attachment['path']) || !is_file($attachment['path'])) {
                continue;
            }
            $mail->addAttachment($attachment['path'], $attachment['name'] ?? basename($attachment['path']));
        }

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpoHTML;
        $mail->send();
    };

    try {
        if ((int) $smtpConfig['port'] === 465) {
            $attemptSend(465, \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS);
        } else {
            $attemptSend((int) $smtpConfig['port'], \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS);
        }

        return ['success' => true, 'debug' => $debugLog];
    } catch (Throwable $e) {
        $debugLog .= '[primario] ' . $e->getMessage();
        if ((int) $smtpConfig['port'] === 465) {
            try {
                $attemptSend(587, \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS);
                return ['success' => true, 'debug' => $debugLog];
            } catch (Throwable $fallbackError) {
                $debugLog .= ' [fallback] ' . $fallbackError->getMessage();
                return ['success' => false, 'error' => $fallbackError->getMessage(), 'debug' => $debugLog];
            }
        }

        return ['success' => false, 'error' => $e->getMessage(), 'debug' => $debugLog];
    }
}

function formatEventDateForEmail($date)
{
    if (!$date) {
        return 'Por definir';
    }

    try {
        $dt = new DateTimeImmutable((string) $date);
        return $dt->format('d/m/Y');
    } catch (Throwable $e) {
        return (string) $date;
    }
}

function formatEventTimeForEmail($time)
{
    if (!$time) {
        return 'Por definir';
    }

    try {
        $dt = new DateTimeImmutable('1970-01-01 ' . (string) $time);
        return $dt->format('H:i');
    } catch (Throwable $e) {
        return substr((string) $time, 0, 5);
    }
}

function buildCourseDisplayName($courseName, $levelName = null)
{
    $courseName = trim((string) $courseName);
    $levelName = trim((string) $levelName);
    return $levelName !== '' ? $courseName . ' - Nivel ' . $levelName : $courseName;
}

function buildBaseEmailLayout($title, $subtitle, $bodyHtml, $footerText = 'SmPro - Soluciones Minimalistas en Proyectos')
{
    return "<!DOCTYPE html>
<html lang='es'>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>{$title}</title></head>
<body style='margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif;'>
<table width='100%' cellpadding='0' cellspacing='0' border='0' style='background:#f4f4f4;padding:20px 0;'>
<tr><td align='center'>
<table width='680' cellpadding='0' cellspacing='0' border='0' style='background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 6px 24px rgba(0,0,0,.08);'>
<tr><td style='background:linear-gradient(135deg,#79fdb5 0%,#00d96b 100%);padding:36px 32px;text-align:center;'>
<h1 style='margin:0;color:#0f2b12;font-size:28px;'>{$title}</h1>
<p style='margin:10px 0 0;color:#1d4d24;font-size:16px;'>{$subtitle}</p>
</td></tr>
<tr><td style='padding:32px;'>{$bodyHtml}</td></tr>
<tr><td style='background:#f7f7f7;padding:20px 32px;text-align:center;border-top:1px solid #e5e5e5;color:#666;font-size:12px;'>{$footerText}</td></tr>
</table>
</td></tr>
</table>
</body>
</html>";
}

function buildCourseConfirmationEmailHtml(array $row)
{
    $courseTitle = buildCourseDisplayName($row['course_name'] ?? '', $row['level_name'] ?? '');
    $duracion = !empty($row['total_duration_hours']) ? $row['total_duration_hours'] . ' horas' : 'Por definir';
    $secciones = !empty($row['section_count']) ? (int) $row['section_count'] : 'Por definir';
    $horasPorSeccion = !empty($row['hours_per_section']) ? $row['hours_per_section'] . ' horas' : 'Por definir';
    $distribucion = !empty($row['schedule_distribution']) ? nl2br(htmlspecialchars((string) $row['schedule_distribution'])) : 'Se compartirá por correo.';

    $body = "
        <p style='color:#333;font-size:16px;line-height:1.6;margin-top:0;'>Hola <strong>" . htmlspecialchars($row['nombre'] ?? '') . "</strong>,</p>
        <p style='color:#333;font-size:16px;line-height:1.6;'>Tu inscripción quedó oficialmente confirmada porque ya contamos con fecha programada y tu pago está validado.</p>
        <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#f9f9f9;border-left:4px solid #4bc712;border-radius:8px;margin:20px 0;'>
            <tr><td>
                <h2 style='margin:0 0 12px;color:#333;font-size:20px;'>Detalles del curso</h2>
                <p style='margin:8px 0;'><strong>Curso:</strong> " . htmlspecialchars($courseTitle) . "</p>
                <p style='margin:8px 0;'><strong>Fecha:</strong> " . htmlspecialchars(formatEventDateForEmail($row['event_date'] ?? null)) . "</p>
                <p style='margin:8px 0;'><strong>Hora:</strong> " . htmlspecialchars(formatEventTimeForEmail($row['event_time'] ?? null)) . " hrs</p>
                <p style='margin:8px 0;'><strong>Duración total:</strong> " . htmlspecialchars((string) $duracion) . "</p>
                <p style='margin:8px 0;'><strong>Secciones:</strong> " . htmlspecialchars((string) $secciones) . "</p>
                <p style='margin:8px 0;'><strong>Horas por sección:</strong> " . htmlspecialchars((string) $horasPorSeccion) . "</p>
            </td></tr>
        </table>
        <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#f9f9f9;border-radius:8px;margin:20px 0;'>
            <tr><td align='center'>
                <h2 style='margin:0 0 12px;color:#333;font-size:20px;'>Acceso a la sesión</h2>
                <a href='" . htmlspecialchars((string) ($row['zoom_link'] ?? '#')) . "' style='display:inline-block;background:#4bc712;color:#fff;text-decoration:none;padding:14px 34px;border-radius:28px;font-weight:bold;'>Unirme al curso</a>
                <p style='margin:16px 0 0;'><strong>ID de reunión:</strong> " . htmlspecialchars((string) ($row['meeting_id'] ?? 'Por definir')) . "<br><strong>Contraseña:</strong> " . htmlspecialchars((string) ($row['meeting_password'] ?? 'Por definir')) . "</p>

                <!-- Credenciales Moodle si aplican -->
                " . (
                    (!empty($row['moodle_username']) || !empty($row['moodle_password']))
                    ? "<div style='margin-top:18px;background:#fff;padding:16px;border-radius:8px;border:1px solid #e6e6e6;text-align:left;display:inline-block;'>" .
                        "<p style='margin:0 0 8px;font-weight:600;color:#333;'>Acceso al LMS</p>" .
                        "<p style='margin:0;font-size:15px;color:#333;'>Usuario: <strong>" . htmlspecialchars($row['moodle_username'] ?? $row['correo']) . "</strong></p>" .
                        "<p style='margin:0;font-size:15px;color:#333;'>Contraseña temporal: <strong>" . htmlspecialchars($row['moodle_password'] ?? '') . "</strong></p>" .
                        "<p style='margin:8px 0 0;font-size:13px;color:#666;'>Al ingresar por primera vez, se te pedirá cambiar la contraseña.</p>" .
                    "</div>"
                    : ""
                ) . "
            </td></tr>
        </table>
        <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#fff3cd;border-radius:8px;margin:20px 0;'>
            <tr><td>
                <strong>Distribución por fechas:</strong><br>{$distribucion}
            </td></tr>
        </table>
    ";

    if (!empty($row['moodle_user_id'])) {
        $lmsUrl = rtrim(MOODLE_SITE_URL, '/') . '/login/index.php';
        $passwordInfo = '';
        if (!empty($row['moodle_password'])) {
            $passwordInfo = "<p style='margin:8px 0;'><strong>Contraseña temporal:</strong> " . htmlspecialchars($row['moodle_password']) . "</p>";
        } else {
            $passwordInfo = "<p style='margin:8px 0;color:#555;font-size:15px;'>Si ya tenías cuenta en Moodle, usa la opción " .
                "<strong>Olvidé mi contraseña</strong> en el sitio de Moodle para recuperar el acceso.</p>";
        }
        $lmsSection = "
            <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#e9f7ff;border-radius:8px;margin:20px 0;'>
                <tr><td align='center'>
                    <h2 style='margin:0 0 12px;color:#333;font-size:20px;'>Acceso al LMS</h2>
                    <p style='margin:8px 0;'>Tu usuario en Moodle es tu correo electrónico.</p>
                    {$passwordInfo}
                    <p style='text-align:center;margin:16px 0 0;'><a href='" . htmlspecialchars($lmsUrl) . "' style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:14px 34px;border-radius:28px;font-weight:bold;'>Entrar al LMS</a></p>
                    <p style='margin:16px 0 0;color:#555;font-size:14px;'>Al ingresar por primera vez, es posible que debas cambiar tu contraseña.</p>
                </td></tr>
            </table>
        ";
        $body .= $lmsSection;
    }

    $body .= "<p style='color:#333;font-size:15px;line-height:1.6;'>Si tienes alguna duda, responde a este correo y con gusto te apoyamos.</p>";

    return buildBaseEmailLayout('Inscripción confirmada', htmlspecialchars($courseTitle), $body);
}

function buildReminderEmailHtml($nombre, $titulo, $fecha, $hora, $zoomLink, $meetingId, $meetingPassword, $tipoRecordatorio, $extraHtml = '')
{
    $recordatorioLabel = $tipoRecordatorio === '1h' ? 'en 1 hora' : 'mañana';
    $body = "
        <p style='color:#333;font-size:16px;line-height:1.6;margin-top:0;'>Hola <strong>" . htmlspecialchars((string) $nombre) . "</strong>,</p>
        <p style='color:#333;font-size:16px;line-height:1.6;'>Te recordamos que <strong>" . htmlspecialchars((string) $titulo) . "</strong> inicia {$recordatorioLabel}.</p>
        <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#f9f9f9;border-left:4px solid #4bc712;border-radius:8px;margin:20px 0;'>
            <tr><td>
                <p style='margin:8px 0;'><strong>Fecha:</strong> " . htmlspecialchars($fecha) . "</p>
                <p style='margin:8px 0;'><strong>Hora:</strong> " . htmlspecialchars($hora) . " hrs</p>
                <p style='margin:8px 0;'><strong>ID de reunión:</strong> " . htmlspecialchars((string) $meetingId) . "</p>
                <p style='margin:8px 0;'><strong>Contraseña:</strong> " . htmlspecialchars((string) $meetingPassword) . "</p>
            </td></tr>
        </table>
        <p style='text-align:center;margin:24px 0;'><a href='" . htmlspecialchars((string) $zoomLink) . "' style='display:inline-block;background:#4bc712;color:#fff;text-decoration:none;padding:14px 34px;border-radius:28px;font-weight:bold;'>Entrar a la sesión</a></p>
        {$extraHtml}
    ";

    return buildBaseEmailLayout('Recordatorio de sesión', htmlspecialchars((string) $titulo), $body);
}

function buildCertificateEmailHtml($nombre, $titulo, $tipo = 'Curso')
{
    $body = "
        <p style='color:#333;font-size:16px;line-height:1.6;margin-top:0;'>Hola <strong>" . htmlspecialchars((string) $nombre) . "</strong>,</p>
        <p style='color:#333;font-size:16px;line-height:1.6;'>Adjuntamos tu certificado correspondiente a <strong>" . htmlspecialchars((string) $titulo) . "</strong>.</p>
        <table width='100%' cellpadding='14' cellspacing='0' border='0' style='background:#f9f9f9;border-radius:8px;margin:20px 0;'>
            <tr><td>
                <p style='margin:0;color:#333;'>Gracias por participar en este {$tipo}. Nos dará gusto acompañarte nuevamente en tus próximos procesos de formación.</p>
            </td></tr>
        </table>
        <p style='color:#333;font-size:15px;line-height:1.6;'>El certificado viaja adjunto a este correo. Si tienes algún problema para abrirlo, responde a este mensaje.</p>
    ";

    return buildBaseEmailLayout('Tu certificado está listo', htmlspecialchars((string) $titulo), $body);
}

function syncMasterclassSiteEvent(PDO $pdo)
{
    if (!tableExists($pdo, 'site_masterclass') || !tableExists($pdo, 'site_events')) {
        return null;
    }

    $stmt = $pdo->query("
        SELECT title, event_date, event_time, modalidad, zoom_link, meeting_id, meeting_password
        FROM site_masterclass
        WHERE id = 1
        LIMIT 1
    ");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['title']) || empty($row['event_date']) || empty($row['event_time'])) {
        return null;
    }

    $stmtExisting = $pdo->prepare("
        SELECT id
        FROM site_events
        WHERE event_type = 'masterclass'
          AND course_id IS NULL
        ORDER BY id
        LIMIT 1
    ");
    $stmtExisting->execute();
    $existingId = $stmtExisting->fetchColumn();

    if ($existingId) {
        $stmtCurrent = $pdo->prepare("
            SELECT title, event_date, event_time
            FROM site_events
            WHERE id = ?
            LIMIT 1
        ");
        $stmtCurrent->execute([$existingId]);
        $current = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

        $scheduleChanged = !$current
            || (string) ($current['title'] ?? '') !== (string) $row['title']
            || (string) ($current['event_date'] ?? '') !== (string) $row['event_date']
            || (string) ($current['event_time'] ?? '') !== (string) $row['event_time'];

        if ($scheduleChanged) {
            $pdo->prepare("DELETE FROM site_events WHERE id = ?")->execute([$existingId]);
        } else {
            $stmtUpdate = $pdo->prepare("
                UPDATE site_events
                SET modalidad = ?, zoom_link = ?, meeting_id = ?, meeting_password = ?, active = 1
                WHERE id = ?
            ");
            $stmtUpdate->execute([
                $row['modalidad'] ?: null,
                $row['zoom_link'] ?: null,
                $row['meeting_id'] ?: null,
                $row['meeting_password'] ?: null,
                $existingId,
            ]);

            return (int) $existingId;
        }
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO site_events (
            event_type, title, course_id, level_id, event_date, event_time, modalidad,
            zoom_link, meeting_id, meeting_password, active, sort_order
        ) VALUES ('masterclass', ?, NULL, NULL, ?, ?, ?, ?, ?, ?, 1, 0)
    ");
    $stmtInsert->execute([
        $row['title'],
        $row['event_date'],
        $row['event_time'],
        $row['modalidad'] ?: null,
        $row['zoom_link'] ?: null,
        $row['meeting_id'] ?: null,
        $row['meeting_password'] ?: null,
    ]);

    return (int) $pdo->lastInsertId();
}

function fetchMasterclassRegistrationById(PDO $pdo, $registrationId)
{
    $stmt = $pdo->prepare("
        SELECT mr.*, mh.title AS masterclass_title, mh.event_date, mh.event_time, mh.is_current,
               se.id AS site_event_id, se.zoom_link, se.meeting_id, se.meeting_password
        FROM masterclass_registrations mr
        JOIN masterclass_history mh ON mh.id = mr.masterclass_history_id
        LEFT JOIN site_events se
            ON se.event_type = 'masterclass'
           AND se.title = mh.title
           AND se.event_date = mh.event_date
           AND se.event_time = mh.event_time
        WHERE mr.id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $registrationId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function fetchCourseRegistrationById(PDO $pdo, $registrationId)
{
    $stmt = $pdo->prepare("
        SELECT cr.*, c.nombre AS course_name, n.nombre AS level_name, se.title AS event_title,
               se.event_date, se.event_time, se.zoom_link, se.meeting_id, se.meeting_password,
               se.total_duration_hours, se.section_count, se.hours_per_section, se.schedule_distribution
        FROM course_registrations cr
        JOIN cursos c ON c.id = cr.course_id
        LEFT JOIN niveles n ON n.id = cr.level_id
        LEFT JOIN site_events se ON se.id = cr.event_id
        WHERE cr.id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $registrationId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function markCourseConfirmationSent(PDO $pdo, $registrationId, $adminId = null)
{
    $stmt = $pdo->prepare("
        UPDATE course_registrations
        SET confirmation_sent_at = NOW(), confirmation_sent_by = ?
        WHERE id = ?
    ");
    $stmt->execute([$adminId, (int) $registrationId]);
}

function sendPendingCourseConfirmations(PDO $pdo, $adminId = null, array $smtpConfig = [])
{
    $results = ['sent' => 0, 'errors' => []];

    foreach (getCourseConfirmationQueue($pdo) as $row) {
        if (!empty($row['moodle_course_id']) && empty($row['moodle_user_id'])) {
            $syncResult = syncCourseRegistrationToMoodle($pdo, $row['id']);
            if ($syncResult['success']) {
                $row['moodle_user_id'] = $syncResult['moodle_user_id'];
                if (!empty($syncResult['password'])) {
                    $row['moodle_password'] = $syncResult['password'];
                }
                if (!empty($syncResult['username'])) {
                    $row['moodle_username'] = $syncResult['username'];
                }
            } else {
                $results['errors'][] = [
                    'registration_id' => $row['id'],
                    'correo' => $row['correo'],
                    'error' => 'Moodle: ' . ($syncResult['error'] ?? 'No se pudo sincronizar el registro con Moodle.'),
                ];
                continue;
            }
        }

        $courseTitle = buildCourseDisplayName($row['course_name'] ?? '', $row['level_name'] ?? '');
        $subject = 'Inscripción confirmada - ' . $courseTitle;
        $html = buildCourseConfirmationEmailHtml($row);
        $result = sendPlatformMail($row['correo'], $subject, $html, 'contacto@smpro.mx', [], $smtpConfig);

        if (!empty($result['success'])) {
            markCourseConfirmationSent($pdo, $row['id'], $adminId);
            $results['sent']++;
        } else {
            $results['errors'][] = [
                'registration_id' => $row['id'],
                'correo' => $row['correo'],
                'error' => $result['error'] ?? 'No se pudo enviar la confirmación.',
            ];
        }
    }

    return $results;
}

function getReminderTypeForEvent(DateTimeImmutable $eventDateTime, DateTimeImmutable $now)
{
    if ($now >= $eventDateTime) {
        return null;
    }

    $oneHourBefore = $eventDateTime->sub(new DateInterval('PT1H'));
    $oneDayBefore = $eventDateTime->sub(new DateInterval('P1D'));

    if ($now >= $oneHourBefore) {
        return '1h';
    }

    if ($now >= $oneDayBefore) {
        return '1d';
    }

    return null;
}

function reminderLogExists(PDO $pdo, $registrationType, $registrationId, $reminderType, $eventId)
{
    $stmt = $pdo->prepare("
        SELECT id
        FROM event_reminder_logs
        WHERE registration_type = ?
          AND registration_id = ?
          AND reminder_type = ?
          AND event_id = ?
        LIMIT 1
    ");
    $stmt->execute([(string) $registrationType, (int) $registrationId, (string) $reminderType, (int) $eventId]);
    return (bool) $stmt->fetchColumn();
}

function insertReminderLog(PDO $pdo, $registrationType, $registrationId, $reminderType, $eventId)
{
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO event_reminder_logs (registration_type, registration_id, reminder_type, event_id)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([(string) $registrationType, (int) $registrationId, (string) $reminderType, (int) $eventId]);
}

function sendPendingEventReminders(PDO $pdo, array $smtpConfig = [])
{
    syncMasterclassSiteEvent($pdo);

    $results = ['sent' => 0, 'errors' => []];
    $now = new DateTimeImmutable('now');

    $stmtMaster = $pdo->query("
        SELECT mr.id, mr.nombre, mr.correo, mh.title AS event_title, mh.event_date, mh.event_time,
               se.id AS event_id, se.zoom_link, se.meeting_id, se.meeting_password
        FROM masterclass_registrations mr
        JOIN masterclass_history mh ON mh.id = mr.masterclass_history_id
        JOIN site_events se
          ON se.event_type = 'masterclass'
         AND se.title = mh.title
         AND se.event_date = mh.event_date
         AND se.event_time = mh.event_time
        WHERE mh.is_current = 1
          AND se.active = 1
    ");
    $masterRows = $stmtMaster->fetchAll(PDO::FETCH_ASSOC);

    foreach ($masterRows as $row) {
        $eventDateTime = new DateTimeImmutable($row['event_date'] . ' ' . $row['event_time']);
        $reminderType = getReminderTypeForEvent($eventDateTime, $now);
        if (!$reminderType || reminderLogExists($pdo, 'masterclass', $row['id'], $reminderType, $row['event_id'])) {
            continue;
        }

        $html = buildReminderEmailHtml(
            $row['nombre'],
            $row['event_title'],
            formatEventDateForEmail($row['event_date']),
            formatEventTimeForEmail($row['event_time']),
            $row['zoom_link'] ?? '',
            $row['meeting_id'] ?? 'Por definir',
            $row['meeting_password'] ?? 'Por definir',
            $reminderType
        );
        $subject = 'Recordatorio - ' . $row['event_title'];
        $result = sendPlatformMail($row['correo'], $subject, $html, 'contacto@smpro.mx', [], $smtpConfig);
        if (!empty($result['success'])) {
            insertReminderLog($pdo, 'masterclass', $row['id'], $reminderType, $row['event_id']);
            $results['sent']++;
        } else {
            $results['errors'][] = ['type' => 'masterclass', 'id' => $row['id'], 'error' => $result['error'] ?? 'No se pudo enviar recordatorio.'];
        }
    }

    $stmtCourse = $pdo->query("
        SELECT cr.id, cr.nombre, cr.correo, c.nombre AS course_name, n.nombre AS level_name,
               se.id AS event_id, se.event_date, se.event_time, se.zoom_link, se.meeting_id, se.meeting_password
        FROM course_registrations cr
        JOIN cursos c ON c.id = cr.course_id
        LEFT JOIN niveles n ON n.id = cr.level_id
        JOIN site_events se ON se.id = cr.event_id
        WHERE cr.payment_confirmed = 1
          AND cr.status = 'scheduled'
          AND se.active = 1
    ");
    $courseRows = $stmtCourse->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courseRows as $row) {
        $eventDateTime = new DateTimeImmutable($row['event_date'] . ' ' . $row['event_time']);
        $reminderType = getReminderTypeForEvent($eventDateTime, $now);
        if (!$reminderType || reminderLogExists($pdo, 'course', $row['id'], $reminderType, $row['event_id'])) {
            continue;
        }

        $courseTitle = buildCourseDisplayName($row['course_name'] ?? '', $row['level_name'] ?? '');
        $html = buildReminderEmailHtml(
            $row['nombre'],
            $courseTitle,
            formatEventDateForEmail($row['event_date']),
            formatEventTimeForEmail($row['event_time']),
            $row['zoom_link'] ?? '',
            $row['meeting_id'] ?? 'Por definir',
            $row['meeting_password'] ?? 'Por definir',
            $reminderType
        );
        $subject = 'Recordatorio - ' . $courseTitle;
        $result = sendPlatformMail($row['correo'], $subject, $html, 'contacto@smpro.mx', [], $smtpConfig);
        if (!empty($result['success'])) {
            insertReminderLog($pdo, 'course', $row['id'], $reminderType, $row['event_id']);
            $results['sent']++;
        } else {
            $results['errors'][] = ['type' => 'course', 'id' => $row['id'], 'error' => $result['error'] ?? 'No se pudo enviar recordatorio.'];
        }
    }

    return $results;
}

function runAutomations(PDO $pdo, $adminId = null, array $smtpConfig = [])
{
    return [
        'confirmations' => sendPendingCourseConfirmations($pdo, $adminId, $smtpConfig),
        'reminders' => sendPendingEventReminders($pdo, $smtpConfig),
    ];
}
