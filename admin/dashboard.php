<?php
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pageTitle = 'Dashboard';

$totalRespondents = (int) db()->query('SELECT COUNT(*) FROM respondents')->fetchColumn();

$completeRespondents = (int) db()->query(
    'SELECT COUNT(*) FROM (
        SELECT respondent_id
        FROM survey_answers
        GROUP BY respondent_id
        HAVING COUNT(*) = ' . total_questions() . '
     ) AS complete_sets'
)->fetchColumn();

require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-3">Dashboard</h1>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-body">
            <div class="text-muted small">Respondents recorded</div>
            <div class="display-6"><?= $totalRespondents ?> / <?= TARGET_RESPONDENTS ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-body">
            <div class="text-muted small">Complete questionnaires</div>
            <div class="display-6"><?= $completeRespondents ?> / <?= TARGET_RESPONDENTS ?></div>
        </div>
    </div>
</div>

<div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/respondents/index.php">Manage respondents</a>
    <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/admin/questionnaire/encode.php">Encode questionnaire</a>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>