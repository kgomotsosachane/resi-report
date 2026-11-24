<?php
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('../frontend/auth/login.php', ['landlord', 'admin']);
$page = '../frontend/landlord/caretakers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    setCaretakerSpeciality(
        (int) ($_POST['caretaker_id'] ?? 0),
        (int) $user['residence_id'],
        (string) ($_POST['speciality'] ?? '')
    );
}

header("Location: $page?done=speciality");
exit;