<?php

function ensureSiteContentTables(PDO $pdo): void
{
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
            event_date DATE NOT NULL,
            event_time TIME NOT NULL,
            modalidad VARCHAR(150) NULL,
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

    $stmt = $pdo->query("
        SELECT event_type, title, event_date, event_time, modalidad
        FROM site_events
        WHERE active = 1
        ORDER BY sort_order, event_date, event_time, id
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        return readLegacySiteConfig($configPath)['calendarEvents'];
    }

    return array_map(static function (array $row): array {
        return [
            'tipo' => normalizeSiteEventType((string) ($row['event_type'] ?? 'evento')),
            'titulo' => $row['title'] ?? '',
            'fecha' => $row['event_date'] ?? '',
            'hora' => $row['event_time'] ? substr((string) $row['event_time'], 0, 5) : '',
            'modalidad' => $row['modalidad'] ?? '',
        ];
    }, $rows);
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
            INSERT INTO site_events (event_type, title, event_date, event_time, modalidad, sort_order, active)
            VALUES (:event_type, :title, :event_date, :event_time, :modalidad, :sort_order, 1)
        ");

        $sort = 1;
        foreach ($events as $event) {
            $title = trim((string) ($event['titulo'] ?? ''));
            $date = trim((string) ($event['fecha'] ?? ''));
            $time = trim((string) ($event['hora'] ?? ''));
            if ($title === '' || $date === '' || $time === '') {
                continue;
            }

            $stmt->execute([
                ':event_type' => normalizeSiteEventType((string) ($event['tipo'] ?? 'evento')),
                ':title' => $title,
                ':event_date' => $date,
                ':event_time' => $time,
                ':modalidad' => trim((string) ($event['modalidad'] ?? '')) ?: null,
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

