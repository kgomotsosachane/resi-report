<?php

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$residenceId = (int) ($_GET['residence'] ?? 0);
$room = strtoupper((string) preg_replace('/\s+/', '', (string) ($_GET['room'] ?? '')));

if ($residenceId < 1 || $room === '' || strlen($room) > 10) {
    echo json_encode(['status' => 'unknown']);
    exit;
}

try {
    if (residenceIsFull($residenceId)) {
        $status = 'full';
    } elseif (roomIsTaken($residenceId, $room)) {
        $status = 'taken';
    } else {
        $status = 'free';
    }
} catch (Throwable $e) {
    error_log('check-room failed: ' . $e->getMessage());
    $status = 'unknown';
}

echo json_encode(['status' => $status]);