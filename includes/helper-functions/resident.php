<?php
declare(strict_types=1);

// ---- Residents ----

// All residents with their issue counts
function getResidenceResidents(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.full_name, u.email, u.room, u.created_at,
                COUNT(i.id) AS total_issues,
                COALESCE(SUM(i.status <> "resolved"), 0) AS open_issues
         FROM users u
         LEFT JOIN issues i ON i.user_id = u.id
         WHERE u.residence_id = ? AND u.role = "resident"
         GROUP BY u.id, u.full_name, u.email, u.room, u.created_at
         ORDER BY LENGTH(u.room), u.room, u.full_name'
    );
    $stmt->execute([$residenceId]);
    return $stmt->fetchAll();
}

// Approve or reject a resident
function setResidentApproval(int $residentId, int $residenceId, string $status): bool
{
    if (!in_array($status, ['approved', 'rejected'], true)) {
        return false;
    }
    $stmt = getDB()->prepare(
        'UPDATE users SET approval_status = ?
         WHERE id = ? AND residence_id = ? AND role = "resident"'
    );
    $stmt->execute([$status, $residentId, $residenceId]);
    return $stmt->rowCount() > 0;
}

// Is the room already used by another resident?
function roomIsTaken(int $residenceId, string $room, ?int $exceptUserId = null): bool
{
    $sql = 'SELECT 1 FROM users WHERE residence_id = ? AND role = "resident" AND room = ?';
    $params = [$residenceId, $room];

    if (REQUIRE_RESIDENT_APPROVAL) {
        $sql .= ' AND approval_status <> "rejected"';
    }
    if ($exceptUserId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $exceptUserId;
    }

    $stmt = getDB()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
}

// A resident's approval status
function getResidentApproval(int $userId): string
{
    if (!REQUIRE_RESIDENT_APPROVAL) {
        return 'approved';
    }
    $stmt = getDB()->prepare('SELECT approval_status FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return (string) ($stmt->fetchColumn() ?: 'pending');
}

// Resident counts for the tabs
function countResidentsByStatus(int $residenceId): array
{
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    $stmt = getDB()->prepare(
        'SELECT approval_status, COUNT(*) FROM users
         WHERE residence_id = ? AND role = "resident" GROUP BY approval_status'
    );
    $stmt->execute([$residenceId]);
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $n) {
        if (isset($counts[$status])) {
            $counts[$status] = (int) $n;
        }
    }
    return $counts;
}

// Block letters in use 
function residenceBlocks(int $residenceId): array
{
    $stmt = getDB()->prepare('SELECT DISTINCT room FROM users WHERE residence_id = ? AND role = "resident" AND room IS NOT NULL');
    $stmt->execute([$residenceId]);

    $blocks = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $room) {
        if (preg_match('/^[A-Z]+/i', (string) $room, $m)) {
            $blocks[strtoupper($m[0])] = true;
        }
    }
    ksort($blocks);
    return array_keys($blocks);
}

// Residents on a tab, with search and block filter
function findResidents(int $residenceId, string $status, string $search = '', string $block = ''): array
{
    $sql = 'SELECT u.id, u.full_name, u.email, u.room, u.created_at, u.approval_status,
                   (SELECT COUNT(*) FROM issues i WHERE i.user_id = u.id) AS total_issues,
                   (SELECT COUNT(*) FROM issues i WHERE i.user_id = u.id AND i.status <> "resolved") AS open_issues,
                   EXISTS(SELECT 1 FROM users o
                           WHERE o.residence_id = u.residence_id AND o.role = "resident"
                             AND o.id <> u.id AND o.room = u.room
                             AND o.approval_status = "approved") AS room_taken
            FROM users u
            WHERE u.residence_id = :rid AND u.role = "resident" AND u.approval_status = :status';
    $params = ['rid' => $residenceId, 'status' => $status];

    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $sql .= ' AND (u.full_name LIKE :q1 OR u.room LIKE :q2 OR u.email LIKE :q3)';
        $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
    }
    if ($block !== '') {
        $sql .= ' AND u.room LIKE :block';
        $params['block'] = addcslashes($block, '%_\\') . '%';
    }

    $sql .= $status === 'pending'
        ? ' ORDER BY u.created_at ASC'
        : ' ORDER BY LENGTH(u.room), u.room, u.full_name';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Total, approved, active and free rooms
function residenceCapacity(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT r.total_rooms,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident"
                    AND u.approval_status = "approved") AS approved,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident"
                    AND u.approval_status <> "rejected") AS active
         FROM residences r WHERE r.id = ?'
    );
    $stmt->execute([$residenceId]);
    $row = $stmt->fetch() ?: ['total_rooms' => 0, 'approved' => 0, 'active' => 0];

    return [
        'total'    => (int) $row['total_rooms'],
        'approved' => (int) $row['approved'],
        'active'   => (int) $row['active'],
        'free'     => max(0, (int) $row['total_rooms'] - (int) $row['approved']),
    ];
}

// Are all rooms taken or pending?
function residenceIsFull(int $residenceId): bool
{
    $c = residenceCapacity($residenceId);
    return $c['total'] > 0 && $c['active'] >= $c['total'];
}

// Approve or reject, checking room and capacity
function reviewResident(int $residentId, int $residenceId, string $decision): string
{
    if (!in_array($decision, ['approve', 'reject'], true)) {
        return 'invalid';
    }

    $db = getDB();
    $db->beginTransaction();

    try {
        $lock = $db->prepare('SELECT total_rooms FROM residences WHERE id = ? FOR UPDATE');
        $lock->execute([$residenceId]);
        $totalRooms = (int) $lock->fetchColumn();

        $stmt = $db->prepare('SELECT room FROM users WHERE id = ? AND residence_id = ? AND role = "resident" LIMIT 1');
        $stmt->execute([$residentId, $residenceId]);
        $resident = $stmt->fetch();

        if (!$resident) {
            $db->rollBack();
            return 'not_found';
        }

        if ($decision === 'approve') {
            $clash = $db->prepare(
                'SELECT 1 FROM users
                 WHERE residence_id = ? AND role = "resident" AND approval_status = "approved"
                   AND room = ? AND id <> ? LIMIT 1'
            );
            $clash->execute([$residenceId, $resident['room'], $residentId]);
            if ($clash->fetchColumn()) {
                $db->rollBack();
                return 'room_taken';
            }

            $count = $db->prepare(
                'SELECT COUNT(*) FROM users
                 WHERE residence_id = ? AND role = "resident" AND approval_status = "approved" AND id <> ?'
            );
            $count->execute([$residenceId, $residentId]);
            if ($totalRooms > 0 && (int) $count->fetchColumn() >= $totalRooms) {
                $db->rollBack();
                return 'residence_full';
            }
        }

        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $db->prepare('UPDATE users SET approval_status = ? WHERE id = ? AND residence_id = ? AND role = "resident"')
           ->execute([$status, $residentId, $residenceId]);

        $db->commit();

        addNotification(
            $residentId,
            'account',
            $status === 'approved' ? 'Your account was approved' : 'Your request was not approved',
            $status === 'approved' ? 'You can now report problems.' : 'Please contact your landlord.',
            'residents/issues.php'
        );

        return $status;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}