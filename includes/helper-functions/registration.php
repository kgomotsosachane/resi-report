<?php
declare(strict_types=1);

// ---- Registration ----

// Sign up a resident
function registerUser(array $data): array
{
    $name     = trim((string) ($data['fullname'] ?? ''));
    $email    = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $role     = (string) ($data['role'] ?? '');
    $room     = trim((string) ($data['room'] ?? ''));
    $resId    = (int) ($data['residence'] ?? 0);

    if ($name === '' || $email === '' || $password === '') {
        return ['success' => false, 'error' => 'empty'];
    }
    if (mb_strlen($name) > 100) {
        return ['success' => false, 'error' => 'name'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'email'];
    }
    if (strlen($password) < 8) {
        return ['success' => false, 'error' => 'password'];
    }
    if (!in_array($role, ['resident', 'landlord'], true)) {
        return ['success' => false, 'error' => 'role'];
    }

    $db = getDB();

    $check = $db->prepare('SELECT id FROM residences WHERE id = ?');
    $check->execute([$resId]);
    if (!$check->fetch()) {
        return ['success' => false, 'error' => 'residence'];
    }

    if ($role === 'resident') {
        $room = strtoupper((string) preg_replace('/\s+/', '', $room));
        if ($room === '' || strlen($room) > 10) {
            return ['success' => false, 'error' => 'room'];
        }
        if (residenceIsFull($resId)) {
            return ['success' => false, 'error' => 'residence_full'];
        }
        if (roomIsTaken($resId, $room)) {
            return ['success' => false, 'error' => 'room_taken'];
        }
    } else {
        $room = null;
    }

    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return ['success' => false, 'error' => 'exists'];
    }

    $columns = ['full_name', 'email', 'password_hash', 'role', 'residence_id', 'room'];
    $values  = [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $resId, $room];

    if (REQUIRE_RESIDENT_APPROVAL && $role === 'resident') {
        $columns[] = 'approval_status';
        $values[]  = 'pending';
    }

    try {
        $insert = $db->prepare(
            'INSERT INTO users (' . implode(', ', $columns) . ')
             VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
        );
        $insert->execute($values);

        if ($role === 'resident' && REQUIRE_RESIDENT_APPROVAL) {
            notifyResidenceLandlords(
                $resId,
                'resident_new',
                'New resident request: ' . $name,
                'Room ' . $room . ' is waiting for your approval.',
                'landlord/residents.php?tab=pending'
            );
        }
    } catch (PDOException $e) {
        error_log('Register failed: ' . $e->getMessage());
        if ($e->getCode() === '23000') {
            $code = str_contains($e->getMessage(), 'uq_residence_room') ? 'room_taken' : 'exists';
            return ['success' => false, 'error' => $code];
        }
        return ['success' => false, 'error' => 'server'];
    }

    return ['success' => true];
}

// Sign up a landlord and create their residence
function registerLandlord(array $d): array
{
    $name     = trim((string) ($d['fullname'] ?? ''));
    $email    = strtolower(trim((string) ($d['email'] ?? '')));
    $phone    = trim((string) ($d['phone'] ?? ''));
    $password = (string) ($d['password'] ?? '');
    $property = trim((string) ($d['property_name'] ?? ''));
    $address  = trim((string) ($d['address'] ?? ''));
    $city     = trim((string) ($d['city'] ?? ''));
    $rooms    = (int) ($d['total_rooms'] ?? 0);
    $terms    = !empty($d['terms']);

    $fail = fn (string $code): array => ['success' => false, 'error' => $code];

    if ($name === '' || $email === '' || $phone === '' || $password === ''
        || $property === '' || $address === '' || $city === '') {
        return $fail('empty');
    }
    if (mb_strlen($name) > 100) {
        return $fail('name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $fail('email');
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (!preg_match('/^[0-9+\s()-]{9,20}$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15) {
        return $fail('phone');
    }
    if (strlen($password) < 8) {
        return $fail('password');
    }
    if (mb_strlen($property) > 100) {
        return $fail('property');
    }
    if (mb_strlen($address) > 255) {
        return $fail('address');
    }
    if (mb_strlen($city) > 100) {
        return $fail('city');
    }
    if ($rooms < 1 || $rooms > 2000) {
        return $fail('rooms');
    }
    if (!$terms) {
        return $fail('terms');
    }

    $db = getDB();

    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return $fail('exists');
    }

    try {
        $db->beginTransaction();

        $db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, "landlord")'
        )->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $db->lastInsertId();

        $db->prepare(
            'INSERT INTO residences (name, address, city, total_rooms, owner_id)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$property, $address, $city, $rooms, $userId]);
        $residenceId = (int) $db->lastInsertId();

        $db->prepare('UPDATE users SET residence_id = ? WHERE id = ?')
           ->execute([$residenceId, $userId]);

        $db->commit();
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Landlord register failed: ' . $e->getMessage());
        return $fail($e->getCode() === '23000' ? 'exists' : 'server');
    }

    return ['success' => true];
}