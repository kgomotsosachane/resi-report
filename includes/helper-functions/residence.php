<?php
declare(strict_types=1);

// ---- Residences ----

function fetchResidences(): array
{
    return getDB()->query('SELECT id, name FROM residences ORDER BY name')->fetchAll();
}

// The landlord's residence and resident count
function getLandlordResidence(int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT r.id, r.name, r.address, r.city, r.total_rooms,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident") AS resident_count
         FROM residences r WHERE r.owner_id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

// Name of a residence
function getResidenceName(int $residenceId): string
{
    $stmt = getDB()->prepare('SELECT name FROM residences WHERE id = ?');
    $stmt->execute([$residenceId]);
    return (string) ($stmt->fetchColumn() ?: '');
}