<?php

require_once __DIR__ . '/platform.php';

function ensureSiteContentTables(PDO $pdo): void
{
    ensurePlatformTables($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_masterclass (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            event_date DATE NULL,
            event_time TIME NULL,
            duration VARCHAR(100) NULL,
            modalidad VARCHAR(150) NULL,
            zoom_link VARCHAR(500) NULL,
            meeting_id VARCHAR(100) NULL,
            meeting_password VARCHAR(100) NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            event_type VARCHAR(50) NOT NULL DEFAULT 'evento',
            title VARCHAR(255) NOT NULL,
            course_id INT NULL,
            level_id INT NULL,
            event_date DATE NOT NULL,
            event_time TIME NOT NULL,
            modalidad VARCHAR(150) NULL,
            zoom_link VARCHAR(500) NULL,
            meeting_id VARCHAR(100) NULL,
            meeting_password VARCHAR(100) NULL,
            total_duration_hours DECIMAL(10,2) NULL,
            section_count INT NULL,
            hours_per_section DECIMAL(10,2) NULL,
            schedule_distribution TEXT NULL,
            internal_notes TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function normalizeSiteEventType(string $type): string
{
    $type = strtolower(trim($type));
    $allowed = ['masterclass', 'curso', 'taller', 'webinar', 'evento'];
    return in_array($type, $allowed, true) ? $type : 'evento';
}

function resolveSiteEventTitle(PDO $pdo, array $event): string
{
    $title = trim((string) ($event['titulo'] ?? ''));
    if ($title !== '') {
        return $title;
    }

    $courseId = !empty($event['curso_id']) ? (int) $event['curso_id'] : 0;
    $levelId = !empty($event['nivel_id']) ? (int) $event['nivel_id'] : 0;
    if (!$courseId) {
        return '';
    }

    $stmt = $pdo->prepare("
        SELECT c.nombre AS course_name, n.nombre AS level_name
        FROM cursos c
        LEFT JOIN niveles n ON n.id = ?
        WHERE c.id = ?
        LIMIT 1
    ");
    $stmt->execute([$levelId ?: null, $courseId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return '';
    }

    $title = $row['course_name'];
    if (!empty($row['level_name'])) {
        $title .= ' - Nivel ' . $row['level_name'];
    }

    return $title;
}

function readLegacySiteConfig(string $configPath): array
{
    if (!file_exists($configPath)) {
        return ['masterClass' => [], 'calendarEvents' => []];
    }

    $content = file_get_contents($configPath);
    $data = json_decode($content, true);
    if (!is_array($data)) {
        return ['masterClass' => [], 'calendarEvents' => []];
    }

    return [
        'masterClass' => is_array($data['masterClass'] ?? null) ? $data['masterClass'] : [],
        'calendarEvents' => is_array($data['calendarEvents'] ?? null) ? $data['calendarEvents'] : [],
    ];
}

function migrateLegacySiteConfigIfNeeded(PDO $pdo, string $configPath): void
{
    ensureSiteContentTables($pdo);

    $hasMasterClass = (bool) $pdo->query("SELECT COUNT(*) FROM site_masterclass")->fetchColumn();
    $hasEvents = (bool) $pdo->query("SELECT COUNT(*) FROM site_events")->fetchColumn();
    if ($hasMasterClass || $hasEvents) {
        return;
    }

    $legacy = readLegacySiteConfig($configPath);
    $masterClass = $legacy['masterClass'];
    $events = $legacy['calendarEvents'];

    if (!empty($masterClass)) {
        saveMasterClassContent($pdo, [
            'title' => (string) ($masterClass['title'] ?? ''),
            'description' => (string) ($masterClass['description'] ?? ''),
            'date' => (string) ($masterClass['date'] ?? ''),
            'time' => (string) ($masterClass['time'] ?? ''),
            'duration' => (string) ($masterClass['duration'] ?? ''),
            'modalidad' => (string) ($masterClass['modalidad'] ?? ''),
            'zoom_link' => (string) ($masterClass['zoom_link'] ?? ''),
            'meeting_id' => (string) ($masterClass['meeting_id'] ?? ''),
            'meeting_password' => (string) ($masterClass['meeting_password'] ?? ''),
        ]);
    }

    if (!empty($events)) {
        $normalizedEvents = [];
        foreach ($events as $index => $event) {
            if (!is_array($event)) {
                continue;
            }
            $normalizedEvents[] = [
                'tipo' => normalizeSiteEventType((string) ($event['tipo'] ?? 'evento')),
                'titulo' => trim((string) ($event['titulo'] ?? '')),
                'fecha' => trim((string) ($event['fecha'] ?? '')),
                'hora' => trim((string) ($event['hora'] ?? '')),
                'modalidad' => trim((string) ($event['modalidad'] ?? '')),
                'sort_order' => $index + 1,
            ];
        }
        replaceSiteEvents($pdo, $normalizedEvents);
    }
}

function getMasterClassContent(PDO $pdo, string $configPath): array
{
    migrateLegacySiteConfigIfNeeded($pdo, $configPath);

    $stmt = $pdo->query("
        SELECT title, description, event_date, event_time, duration, modalidad, zoom_link, meeting_id, meeting_password
        FROM site_masterclass
        WHERE id = 1
        LIMIT 1
    ");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return readLegacySiteConfig($configPath)['masterClass'];
    }

    return [
        'title' => $row['title'] ?? '',
        'description' => $row['description'] ?? '',
        'date' => $row['event_date'] ?? '',
        'time' => $row['event_time'] ? substr((string) $row['event_time'], 0, 5) : '',
        'duration' => $row['duration'] ?? '',
        'modalidad' => $row['modalidad'] ?? '',
        'zoom_link' => $row['zoom_link'] ?? '',
        'meeting_id' => $row['meeting_id'] ?? '',
        'meeting_password' => $row['meeting_password'] ?? '',
    ];
}

function getSiteEvents(PDO $pdo, string $configPath): array
{
    migrateLegacySiteConfigIfNeeded($pdo, $configPath);
    $rows = getDetailedSiteEvents($pdo);
    if (!$rows) {
        return readLegacySiteConfig($configPath)['calendarEvents'];
    }

    return $rows;
}

function saveMasterClassContent(PDO $pdo, array $data): void
{
    ensureSiteContentTables($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO site_masterclass (
            id, title, description, event_date, event_time, duration, modalidad, zoom_link, meeting_id, meeting_password
        ) VALUES (
            1, :title, :description, :event_date, :event_time, :duration, :modalidad, :zoom_link, :meeting_id, :meeting_password
        )
        ON DUPLICATE KEY UPDATE
            title = VALUES(title),
            description = VALUES(description),
            event_date = VALUES(event_date),
            event_time = VALUES(event_time),
            duration = VALUES(duration),
            modalidad = VALUES(modalidad),
            zoom_link = VALUES(zoom_link),
            meeting_id = VALUES(meeting_id),
            meeting_password = VALUES(meeting_password)
    ");
    $stmt->execute([
        ':title' => trim((string) ($data['title'] ?? '')),
        ':description' => trim((string) ($data['description'] ?? '')),
        ':event_date' => trim((string) ($data['date'] ?? '')) ?: null,
        ':event_time' => trim((string) ($data['time'] ?? '')) ?: null,
        ':duration' => trim((string) ($data['duration'] ?? '')) ?: null,
        ':modalidad' => trim((string) ($data['modalidad'] ?? '')) ?: null,
        ':zoom_link' => trim((string) ($data['zoom_link'] ?? '')) ?: null,
        ':meeting_id' => trim((string) ($data['meeting_id'] ?? '')) ?: null,
        ':meeting_password' => trim((string) ($data['meeting_password'] ?? '')) ?: null,
    ]);
}

function replaceSiteEvents(PDO $pdo, array $events): void
{
    ensureSiteContentTables($pdo);

    $pdo->beginTransaction();
    try {
        $pdo->exec("DELETE FROM site_events");
        $stmt = $pdo->prepare("
            INSERT INTO site_events (
                event_type, title, course_id, level_id, event_date, event_time, modalidad,
                zoom_link, meeting_id, meeting_password, total_duration_hours, section_count,
                hours_per_section, schedule_distribution, internal_notes, sort_order, active
            ) VALUES (
                :event_type, :title, :course_id, :level_id, :event_date, :event_time, :modalidad,
                :zoom_link, :meeting_id, :meeting_password, :total_duration_hours, :section_count,
                :hours_per_section, :schedule_distribution, :internal_notes, :sort_order, 1
            )
        ");

        $sort = 1;
        foreach ($events as $event) {
            $date = trim((string) ($event['fecha'] ?? ''));
            $time = trim((string) ($event['hora'] ?? ''));
            $title = resolveSiteEventTitle($pdo, $event);
            if ($title === '' || $date === '' || $time === '') {
                continue;
            }

            $stmt->execute([
                ':event_type' => normalizeSiteEventType((string) ($event['tipo'] ?? 'evento')),
                ':title' => $title,
                ':course_id' => !empty($event['curso_id']) ? (int) $event['curso_id'] : null,
                ':level_id' => !empty($event['nivel_id']) ? (int) $event['nivel_id'] : null,
                ':event_date' => $date,
                ':event_time' => $time,
                ':modalidad' => trim((string) ($event['modalidad'] ?? '')) ?: null,
                ':zoom_link' => trim((string) ($event['link_zoom'] ?? '')) ?: null,
                ':meeting_id' => trim((string) ($event['meeting_id'] ?? '')) ?: null,
                ':meeting_password' => trim((string) ($event['meeting_password'] ?? '')) ?: null,
                ':total_duration_hours' => ($event['duracion_total'] ?? '') !== '' ? $event['duracion_total'] : null,
                ':section_count' => ($event['numero_secciones'] ?? '') !== '' ? $event['numero_secciones'] : null,
                ':hours_per_section' => ($event['horas_por_seccion'] ?? '') !== '' ? $event['horas_por_seccion'] : null,
                ':schedule_distribution' => trim((string) ($event['distribucion_fechas'] ?? '')) ?: null,
                ':internal_notes' => trim((string) ($event['internal_notes'] ?? '')) ?: null,
                ':sort_order' => $sort++,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function exportSiteContentToJson(PDO $pdo, string $configPath): void
{
    $payload = [
        'masterClass' => getMasterClassContent($pdo, $configPath),
        'calendarEvents' => getSiteEvents($pdo, $configPath),
    ];

    file_put_contents($configPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
