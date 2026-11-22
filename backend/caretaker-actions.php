<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/caretaker-mail.php';

$user = requireLogin('../frontend/auth/login.php', ['landlord', 'admin']);
$page = '../frontend/landlord/caretakers.php';

// Codes the caretakers page knows how to show
const CREATE_ERRORS = ['empty', 'name', 'email', 'phone', 'exists', 'server'];

function back(string $page, string $code): void
{
    header('Location: ' . $page . '?done=' . urlencode($code));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    back($page, 'invalid');
}

$residence = getLandlordResidence((int) $user['id']);
if (!$residence) {
    back($page, 'invalid');
}

$residenceId = (int) $residence['id'];
$action      = (string) ($_POST['action'] ?? '');
$caretakerId = (int) ($_POST['id'] ?? 0);

if ($action !== 'create' && $caretakerId <= 0) {
    back($page, 'invalid');
}

try {
    switch ($action) {
        case 'create':
            $result = createCaretaker($residenceId, $_POST);

            if (empty($result['success'])) {
                $_SESSION['old'] = [
                    'name'  => (string) ($_POST['name']  ?? ''),
                    'email' => (string) ($_POST['email'] ?? ''),
                    'phone' => (string) ($_POST['phone'] ?? ''),
                ];
                $error = $result['error'] ?? '';
                back($page, in_array($error, CREATE_ERRORS, true) ? $error : 'server');
            }

            $emailed = sendCaretakerLoginEmail(
                $result['name'], $result['email'], $result['password'], $residence['name']
            );
            $_SESSION['new_caretaker'] = [
                'name'     => $result['name'],
                'email'    => $result['email'],
                'password' => $emailed ? '' : $result['password'],
                'emailed'  => $emailed,
            ];
            back($page, 'created');

        case 'reset':
            $temp = resetCaretakerPassword($caretakerId, $residenceId);
            if ($temp === null) {
                back($page, 'invalid');
            }

            $stmt = getDB()->prepare('SELECT full_name, email FROM users WHERE id = ?');
            $stmt->execute([$caretakerId]);
            $c = $stmt->fetch();
            if (!$c) {
                back($page, 'invalid');
            }

            $emailed = sendCaretakerLoginEmail(
                $c['full_name'], $c['email'], $temp, $residence['name'], true
            );
            $_SESSION['new_caretaker'] = [
                'name'     => $c['full_name'],
                'email'    => $c['email'],
                'password' => $emailed ? '' : $temp,
                'emailed'  => $emailed,
                'reset'    => true,
            ];
            back($page, 'reset');

        case 'activate':
        case 'deactivate':
            $activate = $action === 'activate';
            $ok = setCaretakerActive($caretakerId, $residenceId, $activate);
            back($page, $ok ? ($activate ? 'activated' : 'deactivated') : 'invalid');
    }
} catch (Throwable $e) {
    error_log('caretaker-action: ' . $e->getMessage());
    back($page, 'server');
}

back($page, 'invalid');