<?php
require_once __DIR__ . '/../includes/resident_auth.php';

start_secure_session();
unset($_SESSION['resident_id']);   // leaves any admin session untouched
redirect('/resident/login.php');