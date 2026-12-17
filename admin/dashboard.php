<?php
require_once __DIR__ . '/../includes/functions.php';

require_login();
$pageTitle = 'Dashboard';

$total = total_questions();

$recorded = (int) db()->query('SELECT COUNT(*) FROM respondents')->fetchColumn();

// Puroks of Barangay Matiao with complete responses (all statements answered)
$stmt = db()->prepare(
    'SELECT p.name, p.family_heads,
        (SELECT COUNT(*) FROM respondents r
          WHERE r.purok_id = p.purok_id
            AND r.respondent_id IN (
                SELECT respondent_id FROM survey_answers
                GROUP BY respondent_id HAVING COUNT(*) = ?
            )) AS complete_responses
     FROM puroks p
     JOIN barangays b ON b.barangay_id = p.barangay_id
     WHERE b.name = ?
     ORDER BY p.name'
);
$stmt->execute([$total, 'Matiao']);
$puroks = $stmt->fetchAll();

$totalComplete = array_sum(array_column($puroks, 'complete_responses'));
$purokCovered  = count(array_filter($puroks, fn ($p) => (int) $p['complete_responses'] > 0));

require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-3">Dashboard</h1>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-body">
            <div class="text-muted small">Residents who answered (Barangay Matiao)</div>
            <div class="display-6"><?= $totalComplete ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-body">
            <div class="text-muted small">Puroks with responses</div>
            <div class="display-6"><?= $purokCovered ?> / <?= count($puroks) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-body">
            <div class="text-muted small">Questionnaires recorded</div>
            <div class="display-6"><?= $recorded ?></div>
        </div>
    </div>
</div>

<h2 class="h5 mb-2">Puroks of Barangay Matiao</h2>
<div class="table-responsive mb-4">
<table class="table table-striped align-middle">
    <thead>
        <tr><th>Purok</th><th>Family heads</th><th>Complete responses</th></tr>
    </thead>
    <tbody>
    <?php foreach ($puroks as $p): ?>
        <tr>
            <td><?= h($p['name']) ?></td>
            <td><?= (int) $p['family_heads'] ?></td>
            <td><span class="badge <?= (int) $p['complete_responses'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                <?= (int) $p['complete_responses'] ?>
            </span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/respondents/index.php">Manage respondents</a>
    <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/admin/questionnaire/encode.php">Encode questionnaire</a>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>