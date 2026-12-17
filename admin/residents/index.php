<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
$pageTitle = 'Residents';

$total = total_questions();

$accounts = db()->query(
    'SELECT rs.resident_id, rs.username, rs.created_at, p.name AS purok,
        (SELECT COUNT(*) FROM survey_answers a
          JOIN respondents r ON r.respondent_id = a.respondent_id
          WHERE r.resident_id = rs.resident_id) AS answers
     FROM residents rs
     LEFT JOIN respondents r ON r.resident_id = rs.resident_id
     LEFT JOIN puroks p ON p.purok_id = r.purok_id
     ORDER BY rs.created_at DESC'
)->fetchAll();

require __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Residents</h1>
<p class="text-muted">
    Accounts created through the resident sign-up page. Delete an account to remove its login and any answers it submitted.
</p>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead>
        <tr><th>Username</th><th>Registered</th><th>Purok</th><th>Answers</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php if (!$accounts): ?>
        <tr><td colspan="5" class="text-center text-muted">No resident accounts yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($accounts as $a): ?>
        <tr>
            <td><strong><?= h($a['username']) ?></strong></td>
            <td><?= h($a['created_at']) ?></td>
            <td><?= $a['purok'] ? h($a['purok']) : '<span class="text-muted">Not answered</span>' ?></td>
            <td>
                <span class="badge <?= (int) $a['answers'] === $total ? 'bg-success' : 'bg-secondary' ?>">
                    <?= (int) $a['answers'] ?> / <?= $total ?>
                </span>
            </td>
            <td>
                <form method="post" action="<?= BASE_URL ?>/admin/residents/delete.php" class="d-inline"
                      onsubmit="return confirm('Delete this account and any answers it submitted? This cannot be undone.');">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="resident_id" value="<?= (int) $a['resident_id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>