<?php
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/admin/config.php';
require_once __DIR__ . '/admin/site_content.php';

try {
    $pdo = getDB();
    $configPath = __DIR__ . '/site_config.json';
    syncMasterclassSiteEvent($pdo);
    try {
        sendPendingEventReminders($pdo);
    } catch (Throwable $automationError) {
        error_log('No se pudieron ejecutar recordatorios automáticos: ' . $automationError->getMessage());
    }

    echo json_encode([
        'success' => true,
        'masterClass' => getMasterClassContent($pdo, $configPath),
        'calendarEvents' => getSiteEvents($pdo, $configPath),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
