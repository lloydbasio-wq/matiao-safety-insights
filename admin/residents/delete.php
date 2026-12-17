<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/residents/index.php');
}

csrf_verify();

$residentId = (int) ($_POST['resident_id'] ?? 0);
$pdo = db();

try {
    $pdo->beginTransaction();

    // Remove the answers first (deleting the respondent also deletes its answers)
    $pdo->prepare('DELETE FROM respondents WHERE resident_id = ?')->execute([$residentId]);
    $pdo->prepare('DELETE FROM residents WHERE resident_id = ?')->execute([$residentId]);

    $pdo->commit();
    flash_set('success', 'The account and its answers were deleted.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Account delete failed: ' . $e->getMessage());
    flash_set('danger', 'The account could not be deleted. Nothing was changed.');
}

redirect('/admin/residents/index.php');