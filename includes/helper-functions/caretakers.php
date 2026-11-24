<?php
declare(strict_types=1);

// ---- Caretakers ----

// Random password without look-alike characters
function generateTempPassword(int $length = 10): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $max      = strlen($alphabet) - 1;
    $out      = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

// Caretakers of a residence with their open job count
function getCaretakers(int $residenceId, bool $activeOnly = false): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.full_name AS name, u.email, u.phone, u.speciality, u.is_active, u.created_at,
                COUNT(i.id) AS open_jobs
         FROM users u
         LEFT JOIN issues i ON i.assigned_user_id = u.id AND i.status <> "resolved"
         WHERE u.residence_id = ? AND u.role = "caretaker"' . ($activeOnly ? ' AND u.is_active = 1' : '') . '
         GROUP BY u.id, u.full_name, u.email, u.phone, u.speciality, u.is_active, u.created_at
         ORDER BY u.is_active DESC, u.full_name'
    );
    $stmt->execute([$residenceId]);

    return array_map(fn ($r) => [
        'id'        => (int) $r['id'],
        'name'      => $r['name'],
        'email'     => $r['email'],
        'phone'     => (string) ($r['phone'] ?? ''),
        'speciality' => (string) ($r['speciality'] ?? ''),
        'active'    => (bool) $r['is_active'],
        'open_jobs' => (int) $r['open_jobs'],
        'created'   => date('j M Y', strtotime($r['created_at'])),
    ], $stmt->fetchAll());
}

// Landlord creates a caretaker login (temp password is shown once)
function createCaretaker(int $residenceId, array $d): array
{
    $name  = trim((string) ($d['name'] ?? ''));
    $email = strtolower(trim((string) ($d['email'] ?? '')));
    $phone = trim((string) ($d['phone'] ?? ''));
    $speciality = trim((string) ($d['speciality'] ?? ''));

    $fail = fn (string $code): array => ['success' => false, 'error' => $code];

    if ($name === '' || $email === '') {
        return $fail('empty');
    }
    if (mb_strlen($name) > 100) {
        return $fail('name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $fail('email');
    }
    if ($phone !== '') {
        $digits = preg_replace('/\D/', '', $phone);
        if (!preg_match('/^[0-9+\s()-]{9,20}$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15) {
            return $fail('phone');
        }
    }

    // Empty = handles every category
    if ($speciality !== '' && !in_array($speciality, issueCategories(), true)) {
        return $fail('speciality');
    }

    $db = getDB();
    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return $fail('exists');
    }

    $temp = generateTempPassword();

    try {
        $db->prepare(
            'INSERT INTO users (full_name, email, phone, speciality, password_hash, role, residence_id, must_change_password)
             VALUES (?, ?, ?, ?, ?, "caretaker", ?, 1)'
        )->execute([
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $speciality !== '' ? $speciality : null,
            password_hash($temp, PASSWORD_DEFAULT),
            $residenceId,
        ]);
    } catch (PDOException $e) {
        error_log('Create caretaker failed: ' . $e->getMessage());
        return $fail($e->getCode() === '23000' ? 'exists' : 'server');
    }

    return ['success' => true, 'name' => $name, 'email' => $email, 'password' => $temp];
}

// New temporary password for a caretaker
function resetCaretakerPassword(int $caretakerId, int $residenceId): ?string
{
    $temp = generateTempPassword();
    $stmt = getDB()->prepare(
        'UPDATE users SET password_hash = ?, must_change_password = 1
         WHERE id = ? AND residence_id = ? AND role = "caretaker"'
    );
    $stmt->execute([password_hash($temp, PASSWORD_DEFAULT), $caretakerId, $residenceId]);
    return $stmt->rowCount() > 0 ? $temp : null;
}

// Switch a caretaker on or off
function setCaretakerActive(int $caretakerId, int $residenceId, bool $active): bool
{
    $stmt = getDB()->prepare(
        'UPDATE users SET is_active = ? WHERE id = ? AND residence_id = ? AND role = "caretaker"'
    );
    $stmt->execute([$active ? 1 : 0, $caretakerId, $residenceId]);
    return $stmt->rowCount() > 0;
}

// Change what a caretaker handles ('' = every category)
function setCaretakerSpeciality(int $caretakerId, int $residenceId, string $speciality): bool
{
    $speciality = trim($speciality);
    if ($speciality !== '' && !in_array($speciality, issueCategories(), true)) {
        return false;
    }

    $stmt = getDB()->prepare(
        'UPDATE users SET speciality = ? WHERE id = ? AND residence_id = ? AND role = "caretaker"'
    );
    $stmt->execute([$speciality !== '' ? $speciality : null, $caretakerId, $residenceId]);

    // rowCount is 0 when the value did not change, so check the caretaker exists instead
    $check = getDB()->prepare('SELECT 1 FROM users WHERE id = ? AND residence_id = ? AND role = "caretaker"');
    $check->execute([$caretakerId, $residenceId]);
    return (bool) $check->fetchColumn();
}

// Best active caretaker for a category: a specialist first, then a general one, fewest open jobs first
function findCaretakerForCategory(int $residenceId, string $category): ?int
{
    $stmt = getDB()->prepare(
        'SELECT u.id
         FROM users u
         LEFT JOIN issues i ON i.assigned_user_id = u.id AND i.status <> "resolved"
         WHERE u.residence_id = ? AND u.role = "caretaker" AND u.is_active = 1
           AND (u.speciality = ? OR u.speciality IS NULL)
         GROUP BY u.id, u.speciality
         ORDER BY (u.speciality = ?) DESC, COUNT(i.id) ASC, u.id ASC
         LIMIT 1'
    );
    $stmt->execute([$residenceId, $category, $category]);
    $id = $stmt->fetchColumn();

    return $id !== false ? (int) $id : null;
}

// Give a new issue to the right caretaker (never blocks the report if something fails)
function autoAssignIssue(int $issueId, int $residenceId, string $category): bool
{
    if (defined('AUTO_ASSIGN_ISSUES') && AUTO_ASSIGN_ISSUES === false) {
        return false;
    }

    try {
        $caretakerId = findCaretakerForCategory($residenceId, $category);
        if ($caretakerId === null) {
            return false;
        }
        return assignIssueToCaretaker($issueId, $residenceId, $caretakerId, null);
    } catch (Throwable $e) {
        error_log('autoAssignIssue failed: ' . $e->getMessage());
        return false;
    }
}

// Delete a caretaker and return their open jobs to the landlord
function removeCaretaker(int $caretakerId, int $residenceId, ?int $byUserId = null): ?int
{
    $db = getDB();

    $find = $db->prepare('SELECT id, full_name FROM users WHERE id = ? AND residence_id = ? AND role = "caretaker"');
    $find->execute([$caretakerId, $residenceId]);
    $caretaker = $find->fetch();
    if (!$caretaker) {
        return null;
    }

    $openJobs = [];

    try {
        $db->beginTransaction();

        $jobs = $db->prepare('SELECT id, user_id, title FROM issues WHERE assigned_user_id = ? AND status <> "resolved"');
        $jobs->execute([$caretakerId]);
        $openJobs = $jobs->fetchAll();

        // Unfinished jobs go back to open and unassigned
        $db->prepare(
            'UPDATE issues
             SET assigned_user_id = NULL, assigned_to = NULL,
                 status = IF(status IN ("assigned", "in_progress"), "open", status)
             WHERE assigned_user_id = ? AND status <> "resolved"'
        )->execute([$caretakerId]);

        // Finished jobs keep the name as text
        $db->prepare(
            'UPDATE issues SET assigned_to = ?, assigned_user_id = NULL
             WHERE assigned_user_id = ? AND status = "resolved"'
        )->execute([$caretaker['full_name'], $caretakerId]);

        // Remove their alerts and name on history lines
        foreach ([
            'DELETE FROM notifications WHERE user_id = ?',
            'UPDATE issue_updates SET author_id = NULL WHERE author_id = ?',
        ] as $sql) {
            try {
                $db->prepare($sql)->execute([$caretakerId]);
            } catch (Throwable $e) {
                error_log('removeCaretaker cleanup skipped: ' . $e->getMessage());
            }
        }

        $db->prepare('DELETE FROM users WHERE id = ? AND residence_id = ? AND role = "caretaker"')
           ->execute([$caretakerId, $residenceId]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Remove caretaker failed: ' . $e->getMessage());
        return null;
    }

    foreach ($openJobs as $job) {
        logIssueEvent((int) $job['id'], $byUserId, 'assigned', null, null);
        addNotification(
            (int) $job['user_id'],
            'issue_update',
            'Your issue needs a new caretaker',
            $job['title'] . ': its caretaker was removed. Your landlord will assign someone new.',
            'residents/view-issue.php?id=' . $job['id'],
            (int) $job['id']
        );
    }

    return count($openJobs);
}

// Assign an issue to a caretaker (0 = unassign)
function assignIssueToCaretaker(int $issueId, int $residenceId, int $caretakerId, ?int $byUserId = null): bool
{
    $db = getDB();

    $find = $db->prepare('SELECT user_id, title, assigned_user_id, assigned_to FROM issues WHERE id = ? AND residence_id = ? LIMIT 1');
    $find->execute([$issueId, $residenceId]);
    $issue = $find->fetch();
    if (!$issue) {
        return false;
    }

    // Same choice again changes nothing
    $typedName = trim((string) ($issue['assigned_to'] ?? ''));
    if ((int) ($issue['assigned_user_id'] ?? 0) === $caretakerId && ($caretakerId > 0 || $typedName === '')) {
        return true;
    }

    $caretaker = null;
    if ($caretakerId > 0) {
        $check = $db->prepare(
            'SELECT id, full_name FROM users WHERE id = ? AND residence_id = ? AND role = "caretaker" AND is_active = 1'
        );
        $check->execute([$caretakerId, $residenceId]);
        $caretaker = $check->fetch();
        if (!$caretaker) {
            return false;
        }
    }

    $stmt = $db->prepare(
        'UPDATE issues
         SET assigned_user_id = :cid,
             assigned_to = NULL,
             status = CASE
                 WHEN :set1 = 1 AND status = "open"     THEN "assigned"
                 WHEN :set2 = 0 AND status = "assigned" THEN "open"
                 ELSE status END
         WHERE id = :id AND residence_id = :rid'
    );
    $stmt->execute([
        'cid'  => $caretakerId > 0 ? $caretakerId : null,
        'set1' => $caretakerId > 0 ? 1 : 0,
        'set2' => $caretakerId > 0 ? 1 : 0,
        'id'   => $issueId,
        'rid'  => $residenceId,
    ]);

    if ($caretaker) {
        logIssueEvent($issueId, $byUserId, 'assigned', null, $caretaker['full_name']);
        addNotification(
            (int) $issue['user_id'],
            'issue_update',
            'Your issue was assigned',
            $issue['title'] . ' is now with ' . $caretaker['full_name'] . '.',
            'residents/view-issue.php?id=' . $issueId,
            $issueId
        );
        addNotification(
            (int) $caretaker['id'],
            'issue_update',
            'New job: ' . $issue['title'],
            'Open your jobs to see the details.',
            'caretaker/issues.php',
            $issueId
        );
    } else {
        logIssueEvent($issueId, $byUserId, 'assigned', null, null);
    }

    return true;
}

// A caretaker's own jobs, unresolved and urgent first
function getCaretakerIssues(int $caretakerId): array
{
    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.description, i.category, i.room, i.location, i.urgency, i.status,
                i.staff_note, i.photo_path, i.created_at, u.full_name AS resident_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         WHERE i.assigned_user_id = ?
         ORDER BY i.status = "resolved", i.urgency = "urgent" DESC, i.created_at DESC'
    );
    $stmt->execute([$caretakerId]);
    return $stmt->fetchAll();
}

// A caretaker updates one of their own jobs
function updateCaretakerIssue(int $issueId, int $caretakerId, string $status, string $note): bool
{
    if (!in_array($status, ['assigned', 'in_progress', 'resolved'], true)) {
        return false;
    }

    $find = getDB()->prepare('SELECT residence_id, title, room FROM issues WHERE id = ? AND assigned_user_id = ? LIMIT 1');
    $find->execute([$issueId, $caretakerId]);
    $issue = $find->fetch();
    if (!$issue) {
        return false;
    }

    $note = mb_substr(trim($note), 0, 255);

    if (!updateIssueStatus($issueId, (int) $issue['residence_id'], $status, $note, $caretakerId)) {
        return false;
    }

    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_update',
        ($status === 'resolved' ? 'Resolved by caretaker: ' : 'Caretaker update: ') . $issue['title'],
        'Room ' . $issue['room'] . ($note !== '' ? ': ' . $note : ''),
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}