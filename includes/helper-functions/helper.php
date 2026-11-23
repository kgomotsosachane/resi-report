<?php
declare(strict_types=1);

// ---- Helpers ----

if (!function_exists('e')) {
    // Escape text for safe HTML output
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Turn a date into "5 minutes ago"
function timeAgo(string $datetime): string
{
    $timestamp = strtotime($datetime);

    if ($timestamp === false) {
        return 'just now';
    }

    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'just now';
    }

    $units = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
    ];

    foreach ($units as $seconds => $name) {
        if ($diff >= $seconds) {
            $n = (int) floor($diff / $seconds);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }

    return 'just now';
}