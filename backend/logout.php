<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../frontend/auth/login.php');
exit;
 