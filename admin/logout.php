<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/admin/login.php');
exit;