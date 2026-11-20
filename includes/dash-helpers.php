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