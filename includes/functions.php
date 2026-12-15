<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const TARGET_RESPONDENTS = 20;

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function flash_set(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function flash_get(): ?array
{
    start_secure_session();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function total_questions(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM survey_questions')->fetchColumn();
}