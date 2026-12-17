<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/respondents/index.php');
}

csrf_verify();

$respondentId = (int) ($_POST['respondent_id'] ?? 0);

$stmt = db()->prepare('DELETE FROM respondents WHERE respondent_id = ? AND resident_id IS NULL');
$stmt->execute([$respondentId]);

if ($stmt->rowCount() > 0) {
    flash_set('success', 'The respondent and its answers were deleted.');
} else {
    flash_set('danger', 'This response came from a resident account. Delete it from the Residents page.');
}

redirect('/admin/respondents/index.php');