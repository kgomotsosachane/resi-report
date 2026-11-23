<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/** Hours an unresolved issue may wait before it counts as overdue. */
const ISSUE_SLA_HOURS = ['urgent' => 6, 'high' => 12, 'normal' => 24, 'low' => 48];

function waitingTime(int $minutes): string
{
    $minutes = max(0, $minutes);
    if ($minutes < 60) {
        return $minutes <= 1 ? 'a few minutes' : $minutes . ' minutes';
    }
    $hours = intdiv($minutes, 60);
    if ($hours < 24) {
        return $hours . ' hour' . ($hours > 1 ? 's' : '');
    }
    $days = intdiv($hours, 24);
    if ($days < 14) {
        return $days . ' day' . ($days > 1 ? 's' : '');
    }
    return intdiv($days, 7) . ' weeks';
}

function isOverdue(string $priority, int $ageMinutes, string $status): bool
{
    if ($status === 'resolved') {
        return false;
    }
    return ($ageMinutes / 60) > (ISSUE_SLA_HOURS[$priority] ?? 72);
}

function dashIssueCounts(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT COALESCE(SUM(status = "open"), 0)        AS open_count,
                COALESCE(SUM(status = "assigned"), 0)    AS assigned_count,
                COALESCE(SUM(status = "in_progress"), 0) AS progress_count,
                COALESCE(SUM(status = "resolved"), 0)    AS resolved_count,
                COALESCE(SUM(urgency = "urgent" AND status <> "resolved"), 0) AS urgent_count
         FROM issues WHERE residence_id = ?'
    );
    $stmt->execute([$residenceId]);
    $r = $stmt->fetch();

    return [
        'open'        => (int) $r['open_count'],
        'assigned'    => (int) $r['assigned_count'],
        'in_progress' => (int) $r['progress_count'],
        'resolved'    => (int) $r['resolved_count'],
        'urgent'      => (int) $r['urgent_count'],
    ];
}

function dashRoomStats(int $residenceId, int $totalRooms): array
{
    $stmt = getDB()->prepare(
        'SELECT COUNT(DISTINCT room) FROM users
         WHERE residence_id = ? AND role = "resident" AND approval_status = "approved"
           AND room IS NOT NULL AND room <> ""'
    );
    $stmt->execute([$residenceId]);

    return ['total' => $totalRooms, 'occupied' => (int) $stmt->fetchColumn()];
}

//  Residents waiting for approval 
function dashPendingResidents(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.full_name, u.room,
                (SELECT COUNT(*) FROM users o
                  WHERE o.residence_id = u.residence_id AND o.role = "resident"
                    AND o.approval_status = "approved" AND o.room = u.room AND o.id <> u.id) AS room_taken,
                (SELECT COUNT(*) FROM users d
                  WHERE d.residence_id = u.residence_id AND d.role = "resident"
                    AND d.id <> u.id AND LOWER(d.full_name) = LOWER(u.full_name)) AS duplicates
         FROM users u
         WHERE u.residence_id = ? AND u.role = "resident" AND u.approval_status = "pending"
         ORDER BY u.created_at'
    );
    $stmt->execute([$residenceId]);

    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $problem = null;
        if ((int) $r['room_taken'] > 0) {
            $problem = 'Room already allocated';
        } elseif ((int) $r['duplicates'] > 0) {
            $problem = 'Possible duplicate';
        }
        $checks = [
            (int) $r['room_taken'] > 0
                ? ['type' => 'bad', 'text' => 'Room ' . $r['room'] . ' is already allocated']
                : ['type' => 'ok',  'text' => 'Room ' . $r['room'] . ' is free'],
            (int) $r['duplicates'] > 0
                ? ['type' => 'warn', 'text' => 'Possible duplicate: another resident has this name']
                : ['type' => 'ok',   'text' => 'No duplicate found'],
        ];

        $out[] = [
            'id'      => (int) $r['id'],
            'name'    => $r['full_name'],
            'room'    => $r['room'],
            'problem' => $problem,
            'checks'  => $checks,
        ];
    }
    return $out;
}

/* Issues needing the landlord: urgent, overdue or unassigned, most important first. */
function dashAttentionIssues(int $residenceId, int $limit = 6): array
{
    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.urgency AS priority, i.status,
                COALESCE(c.full_name, NULLIF(i.assigned_to, "")) AS assigned_to,
                COALESCE(NULLIF(i.location, ""), CONCAT("Room ", i.room)) AS place,
                TIMESTAMPDIFF(MINUTE, i.created_at, NOW()) AS age_minutes
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.residence_id = ? AND i.status <> "resolved"'
    );
    $stmt->execute([$residenceId]);

    $rank  = ['urgent' => 0, 'high' => 1, 'normal' => 2, 'low' => 3];
    $items = [];

    foreach ($stmt->fetchAll() as $r) {
        $age        = (int) $r['age_minutes'];
        $overdue    = isOverdue($r['priority'], $age, $r['status']);
        $unassigned = $r['assigned_to'] === null;

        // Handled and on time: nothing for the landlord to do
        if ($r['priority'] !== 'urgent' && !$overdue && !$unassigned) {
            continue;
        }

        $items[] = [
            'sort' => [
                $r['priority'] === 'urgent' ? 0 : 1,
                $overdue ? 0 : 1,
                $rank[$r['priority']] ?? 3,
                $unassigned ? 0 : 1,
                -$age,
            ],
            'row' => [
                'id'       => (int) $r['id'],
                'title'    => $r['title'],
                'where'    => $r['place'],
                'wait'     => waitingTime($age),
                'priority' => $r['priority'],
                'status'   => $r['status'],
                'assigned' => $r['assigned_to'],
                'overdue'  => $overdue,
            ],
        ];
    }

    usort($items, fn($a, $b) => $a['sort'] <=> $b['sort']);

    return array_column(array_slice($items, 0, $limit), 'row');
}

?>