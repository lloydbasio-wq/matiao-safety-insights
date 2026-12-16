<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/respondents/index.php');
}

csrf_verify();

if (!isset($_POST['age_eligible'], $_POST['consent_confirmed'])) {
    flash_set('danger', 'Both confirmations are required before adding a respondent.');
    redirect('/admin/respondents/index.php');
}

$count = (int) db()->query('SELECT COUNT(*) FROM respondents')->fetchColumn();
if ($count >= TARGET_RESPONDENTS) {
    flash_set('danger', 'The target of ' . TARGET_RESPONDENTS . ' respondents has already been reached.');
    redirect('/admin/respondents/index.php');
}

// Next code = highest existing number + 1, so codes never repeat
$next = (int) db()->query(
    'SELECT COALESCE(MAX(CAST(SUBSTRI           NG(respondent_code, 2) AS UNSIGNED)), 0) + 1 FROM respondents'
)->fetchColumn();

$code = 'R' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);

$stmt = db()->prepare(
    'INSERT INTO respondents (respondent_code, age_eligible, consent_confirmed, entry_date)
    VALUES (?, 1, 1, CURDATE())'
);
$stmt->execute([$code]);

flash_set('success', "Respondent $code added.");
redirect('/admin/respondents/index.php');