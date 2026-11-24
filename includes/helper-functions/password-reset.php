<?php
declare(strict_types=1);

// ---- Password reset ----

// How long a reset link works
const PASSWORD_RESET_MINUTES = 60;

// Create a reset token for an email 
function createPasswordReset(string $email): ?array
{
    $db   = getDB();
    $find = $db->prepare('SELECT id, full_name, email FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $find->execute([strtolower($email)]);
    $user = $find->fetch();
    if (!$user) {
        return null;
    }

    $db->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL')
       ->execute([(int) $user['id']]);

    $token = bin2hex(random_bytes(32));
    $db->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ' . (int) PASSWORD_RESET_MINUTES . ' MINUTE))'
    )->execute([(int) $user['id'], hash('sha256', $token)]);

    return ['name' => $user['full_name'], 'email' => $user['email'], 'token' => $token];
}

// Full link to the reset page 
function passwordResetLink(string $token): string
{
    $base = defined('APP_URL') ? APP_URL : 'http://localhost/resi-report';
    return rtrim($base, '/') . '/frontend/auth/reset-password.php?token=' . urlencode($token);
}

// Email the link 
function sendPasswordResetEmail(array $reset): void
{
    $link = passwordResetLink($reset['token']);

    if (APP_DEBUG) {
        error_log('Password reset link for ' . $reset['email'] . ': ' . $link);
    }

    $body = 'Hi ' . $reset['name'] . ",\n\n"
          . "Use this link to choose a new password. It works for " . PASSWORD_RESET_MINUTES . " minutes:\n\n"
          . $link . "\n\n"
          . "If you did not ask for this, you can ignore this email.";

    @mail($reset['email'], 'ResiReport: reset your password', $body, 'From: no-reply@resireport.local');
}

// The reset row for a token if it is unused and not expired (null if not)
function findValidPasswordReset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $stmt = getDB()->prepare(
        'SELECT id, user_id FROM password_resets
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    return $stmt->fetch() ?: null;
}

// Save the new password and use up the token
function resetPasswordWithToken(string $token, string $newPassword): bool
{
    $reset = findValidPasswordReset($token);
    if (!$reset || strlen($newPassword) < 8) {
        return false;
    }

    $db = getDB();

    try {
        $db->beginTransaction();

        $db->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
           ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $reset['user_id']]);

        $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')
           ->execute([(int) $reset['id']]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Password reset failed: ' . $e->getMessage());
        return false;
    }

    return true;
}