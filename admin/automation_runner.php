<?php
require_once __DIR__ . '/config.php';

$pdo = getDB();
$smtpConfig = getDefaultSmtpConfig();

// Detect source and optional provided key (CLI arg --key= or GET param key)
$providedKey = null;
if (PHP_SAPI === 'cli') {
    $runSource = 'cron';
    foreach (isset($argv) ? $argv : [] as $arg) {
        if (strpos($arg, '--key=') === 0) {
            $providedKey = substr($arg, 6);
            break;
        }
    }
    $notes = 'Ejecución desde CLI / cron';
} else {
    $runSource = 'web_runner';
    $providedKey = $_GET['key'] ?? null;
    $notes = 'Ejecución desde automation_runner.php (web)';
}

$adminId = null;

// If CRON_RUN_KEY is set, require it when running without an authenticated session
if (defined('CRON_RUN_KEY') && CRON_RUN_KEY !== '') {
    if (!$providedKey) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Clave de cron requerida\n");
            exit(2);
        }
        http_response_code(403);
        exit('Clave de cron requerida.');
    }

    if ($providedKey !== CRON_RUN_KEY) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Clave de cron inválida\n");
            exit(2);
        }
        http_response_code(403);
        exit('Clave de cron inválida.');
    }
}

if (PHP_SAPI !== 'cli') {
    // If web runner and no valid key, require authentication as before
    if (empty($providedKey)) {
        requerirAutenticacion();
        $adminActual = obtenerAdminActual($pdo);
        if (!adminCan($adminActual, 'manage_settings')) {
            http_response_code(403);
            exit('No tienes permisos para ejecutar automatizaciones.');
        }
        $adminId = $adminActual['id'] ?? null;
    }
}

reassignCourseRegistrationsWithoutEvent($pdo);
syncMasterclassSiteEvent($pdo);

$runId = uniqid('automation_', true);

try {
    $result = runAutomations($pdo, $adminId, $smtpConfig);
} catch (Throwable $e) {
    $payload = [
        'success' => false,
        'error' => $e->getMessage(),
        'run_id' => $runId,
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
    'run_source' => $runSource,
    'notes' => $notes,
    'run_id' => $runId,
];

// Normalize confirmations result
if (!empty($result['confirmations']) && is_array($result['confirmations'])) {
    $payload['confirmations_sent'] = (int) ($result['confirmations']['sent'] ?? 0);
    $payload['confirmations_errors'] = $result['confirmations']['errors'] ?? [];
} else {
    $payload['confirmations_sent'] = 0;
    $payload['confirmations_errors'] = [];
}

// Normalize reminders
if (!empty($result['reminders']) && is_array($result['reminders'])) {
    $payload['reminders_queued'] = (int) ($result['reminders']['queued'] ?? 0);
} else {
    $payload['reminders_queued'] = 0;
}

// Write a simple run log
$logFile = __DIR__ . '/automation.log';
@file_put_contents($logFile, date('Y-m-d H:i:s') . " | run_source={$runSource} | run_id=" . ($payload['run_id'] ?? 'null') . " | confirmations_sent=" . $payload['confirmations_sent'] . "\n", FILE_APPEND | LOCK_EX);

if (PHP_SAPI === 'cli') {
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
