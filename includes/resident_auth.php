<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function resident_id(): ?int
{
    start_secure_session();
    return isset($_SESSION['resident_id']) ? (int) $_SESSION['resident_id'] : null;
}

function require_resident(): int
{
    $id = resident_id();
    if ($id === null) {
        redirect('/resident/login.php');
    }
    return $id;
}