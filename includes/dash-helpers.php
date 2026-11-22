<?php

require_once __DIR__ . '/functions.php';

const DASH_LOGIN_URL = '../auth/login.php';


function require_landlord(): array
{
    return requireLogin(DASH_LOGIN_URL, ['landlord', 'admin']);
}

function landlord_residence(array $user): array
{
    return getLandlordResidence((int) $user['id']) ?? [
        'id'             => 0,
        'name'           => 'your residence',
        'address'        => '',
        'city'           => '',
        'total_rooms'    => 0,
        'resident_count' => 0,
    ];
}

function csrf_token(): string
{
    return csrfToken();
}

function csrf_field(): string
{
    return csrfField();
}
function status_pill(string $status): string
{
    $map = [
        'open'        => ['Open', 'pill-open'],
        'assigned'    => ['Assigned', 'pill-assigned'],
        'in_progress' => ['In progress', 'pill-progress'],
        'resolved'    => ['Resolved', 'pill-resolved'],
    ];
    [$text, $class] = $map[$status] ?? [ucfirst($status), 'pill-normal'];
    return '<span class="pill ' . $class . '">' . e($text) . '</span>';
}
function priority_pill(string $priority): string
{
    $map = ['urgent' => 'pill-urgent', 'high' => 'pill-assigned'];
    $class = $map[$priority] ?? 'pill-normal';
    return '<span class="pill ' . $class . '">' . e(ucfirst($priority)) . '</span>';
}

function check_line(array $check): string
{
    $icons = ['ok' => '&#10003;', 'bad' => '!', 'warn' => '!'];
    $type  = $check['type'] ?? 'ok';
    return '<div class="dcheck dcheck-' . e($type) . '"><i>' . ($icons[$type] ?? '!') . '</i><span>' . e($check['text'] ?? '') . '</span></div>';
}

// ---- Caretaker pages 

function require_caretaker(): array
{
    return requireLogin(DASH_LOGIN_URL, ['caretaker']);
}

// Sidebar menu for caretakers 
function caretaker_nav(int $openJobs = 0): array
{
    return [
        'overview' => ['dashboard.php', 'fa-table-cells-large', 'Overview',  0],
        'issues'   => ['issues.php',    'fa-list-check',        'My issues', $openJobs],
        'settings' => ['settings.php',  'fa-gear',              'Settings',  0],
    ];
}

function getCaretakerIssue(int $issueId, int $caretakerId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT i.*, u.full_name AS resident_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         WHERE i.id = ? AND i.assigned_user_id = ? LIMIT 1'
    );
    $stmt->execute([$issueId, $caretakerId]);
    return $stmt->fetch() ?: null;
}