<?php
require_once __DIR__ . '/config.php';

$pdo = getDB();
$smtpConfig = getDefaultSmtpConfig();
$runSource = PHP_SAPI === 'cli' ? 'cron' : 'web_runner';
$notes = PHP_SAPI === 'cli'
    ? 'Ejecución desde CLI / cron'
    : 'Ejecución desde automation_runner.php';
$adminId = null;

if (PHP_SAPI !== 'cli') {
    requerirAutenticacion();
    $adminActual = obtenerAdminActual($pdo);
    if (!adminCan($adminActual, 'manage_settings')) {
        http_response_code(403);
        exit('No tienes permisos para ejecutar automatizaciones.');
    }
    $adminId = $adminActual['id'] ?? null;
}

reassignCourseRegistrationsWithoutEvent($pdo);
syncMasterclassSiteEvent($pdo);

try {
    $result = runAutomationCycle($pdo, $adminId, $smtpConfig, $runSource, 80, $notes);
} catch (Throwable $e) {
    $payload = [
        'success' => false,
        'error' => $e->getMessage(),
    ];

    if (PHP_SAPI === 'cli') {
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
        exit(1);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$payload = [
    'success' => true,
    'run_id' => $result['run_id'] ?? null,
    'confirmations_queued' => (int) ($result['confirmations']['queued'] ?? 0),
    'reminders_queued' => (int) ($result['reminders']['queued'] ?? 0),
    'dispatch_processed' => (int) ($result['dispatch']['processed'] ?? 0),
    'dispatch_sent' => (int) ($result['dispatch']['sent'] ?? 0),
    'dispatch_failed' => (int) ($result['dispatch']['failed'] ?? 0),
    'pending_after_run' => (int) ($result['dispatch']['remaining_pending'] ?? 0),
];

if (PHP_SAPI === 'cli') {
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
