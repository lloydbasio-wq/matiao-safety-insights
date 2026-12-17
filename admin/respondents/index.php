<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
$pageTitle = 'Respondents';

$rows = db()->query(
    'SELECT r.respondent_id, r.respondent_code, r.entry_date, COUNT(a.answer_id) AS answered
    FROM respondents r
    LEFT JOIN survey_answers a ON a.respondent_id = r.respondent_id
    GROUP BY r.respondent_id, r.respondent_code, r.entry_date
    ORDER BY r.respondent_code'
)->fetchAll();

$total = count($rows);
$totalQuestions = total_questions();

require __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="h3 mb-3">Respondents</h1>
<p class="text-muted"><?= $total ?> respondents recorded.</p>

<form method="post" action="<?= BASE_URL ?>/admin/respondents/add.php" class="card card-body mb-4">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="age_eligible" value="1" id="age_eligible" required>
        <label class="form-check-label" for="age_eligible">The respondent is 25 years old or above</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="consent_confirmed" value="1" id="consent_confirmed" required>
        <label class="form-check-label" for="consent_confirmed">The respondent voluntarily agreed to participate</label>
    </div>
    <button type="submit" class="btn btn-primary">Add next respondent</button>
</form>

<div class="table-responsive">
<table class="table table-bordered table-striped bg-white align-middle">
    <thead>
        <tr>
            <th>Code</th>
            <th>Date entered</th>
            <th>Statements answered</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="4" class="text-center text-muted">No respondents yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><strong><?= h($row['respondent_code']) ?></strong></td>
            <td><?= h($row['entry_date']) ?></td>
            <td>
                <span class="badge <?= (int) $row['answered'] === $totalQuestions ? 'bg-success' : 'bg-warning text-dark' ?>">
                    <?= (int) $row['answered'] ?> / <?= $totalQuestions ?>
                </span>
            </td>
            <td>
                <a class="btn btn-sm btn-outline-primary"
                href="<?= BASE_URL ?>/admin/questionnaire/encode.php?respondent_id=<?= (int) $row['respondent_id'] ?>">
                    <?= (int) $row['answered'] > 0 ? 'Edit answers' : 'Encode answers' ?>
                </a>
                <form method="post" action="<?= BASE_URL ?>/admin/respondents/delete.php" class="d-inline"
            onsubmit="return confirm('Delete this respondent and all of its answers? This cannot be undone.');">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="respondent_id" value="<?= (int) $row['respondent_id'] ?>">
    <button class="btn btn-sm btn-outline-danger ms-1">Delete</button>
</form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>