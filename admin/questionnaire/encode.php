<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
$pageTitle = 'Encode Questionnaire';

$respondents = db()->query(
    'SELECT respondent_id, respondent_code FROM respondents ORDER BY respondent_code'
)->fetchAll();

$questions = db()->query(
    'SELECT q.question_id, q.question_number, q.question_text,
            s.section_id, s.section_code, s.title
     FROM survey_questions q
     JOIN survey_sections s ON s.section_id = q.section_id
     ORDER BY s.section_id, q.question_number'
)->fetchAll();

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $isPost ? ($_POST['action'] ?? '') : '';
$respondentId = (int) ($isPost ? ($_POST['respondent_id'] ?? 0) : ($_GET['respondent_id'] ?? 0));
$errors = [];
$ratings = [];    // question_id (string) => rating (string '1'..'5')
$mode = 'form';   // form | review

// Load the selected respondent
$respondent = null;
if ($respondentId > 0) {
    $stmt = db()->prepare('SELECT respondent_id, respondent_code FROM respondents WHERE respondent_id = ?');
    $stmt->execute([$respondentId]);
    $respondent = $stmt->fetch() ?: null;
}

if (!$isPost && $respondent) {
    // Prefill any answers already saved for this respondent
    $stmt = db()->prepare('SELECT question_id, rating FROM survey_answers WHERE respondent_id = ?');
    $stmt->execute([$respondent['respondent_id']]);
    foreach ($stmt->fetchAll() as $row) {
        $ratings[(string) $row['question_id']] = (string) $row['rating'];
    }
}

if ($isPost) {
    csrf_verify();

    $posted = is_array($_POST['ratings'] ?? null) ? $_POST['ratings'] : [];

    if (!$respondent) {
        $errors[] = 'Select a valid respondent code.';
    }

    foreach ($questions as $q) {
        $qid = (string) $q['question_id'];
        $value = $posted[$qid] ?? '';
        $label = 'Part ' . $q['section_code'] . ', statement ' . $q['question_number'];

        if (in_array($value, ['1', '2', '3', '4', '5'], true)) {
            $ratings[$qid] = $value;
        } else {
            $errors[] = "$label has no valid rating (1 to 5).";
        }
    }

    if (!$errors && $action === 'review') {
        $mode = 'review';
    }

    if (!$errors && $action === 'save') {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $pdo->prepare('DELETE FROM survey_answers WHERE respondent_id = ?')
                ->execute([$respondent['respondent_id']]);

            $insert = $pdo->prepare(
                'INSERT INTO survey_answers (respondent_id, question_id, rating) VALUES (?, ?, ?)'
            );
            foreach ($ratings as $qid => $rating) {
                $insert->execute([$respondent['respondent_id'], (int) $qid, (int) $rating]);
            }

            $pdo->commit();
            flash_set('success', "Answers for {$respondent['respondent_code']} saved.");
            redirect('/admin/respondents/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Survey save failed: ' . $e->getMessage());
            $errors[] = 'The answers could not be saved. Nothing was changed. Please try again.';
        }
    }
}

$ratingLabels = [
    5 => 'Strongly Agree', 4 => 'Agree', 3 => 'Neither', 2 => 'Disagree', 1 => 'Strongly Disagree',
];

require __DIR__ . '/../../includes/admin_header.php';
?>

<h1 class="h3 mb-3">Encode Questionnaire</h1>

<!-- Respondent selector (GET, separate from the answer form) -->
<form method="get" class="card card-body mb-4">
    <label for="respondent_id" class="form-label fw-semibold">Respondent code</label>
    <div class="input-group">
        <select name="respondent_id" id="respondent_id" class="form-select" required>
            <option value="">-- Select respondent --</option>
            <?php foreach ($respondents as $r): ?>
                <option value="<?= (int) $r['respondent_id'] ?>"
                    <?= $respondent && (int) $respondent['respondent_id'] === (int) $r['respondent_id'] ? 'selected' : '' ?>>
                    <?= h($r['respondent_code']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary" type="submit">Load</button>
    </div>
    <?php if (!$respondents): ?>
        <div class="form-text text-danger">No respondents yet. Add one on the Respondents page first.</div>
    <?php endif; ?>
</form>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!$respondent): ?>
    <div class="alert alert-info">Select a respondent code above to begin encoding.</div>

<?php elseif ($mode === 'review'): ?>
    <!-- Confirmation page: final check before saving -->
    <div class="card card-body mb-3">
        <h2 class="h5">Confirm answers for <?= h($respondent['respondent_code']) ?></h2>
        <p class="text-muted mb-0">Check every rating. Click "Confirm and save" only if all answers are correct.</p>
    </div>

    <div class="table-responsive">
    <table class="table table-bordered bg-white align-middle">
        <thead>
            <tr><th>Part</th><th>No.</th><th>Statement</th><th>Rating</th></tr>
        </thead>
        <tbody>
        <?php foreach ($questions as $q): $qid = (string) $q['question_id']; ?>
            <tr>
                <td><?= h($q['section_code']) ?></td>
                <td><?= (int) $q['question_number'] ?></td>
                <td><?= h($q['question_text']) ?></td>
                <td>
                    <strong><?= (int) $ratings[$qid] ?></strong>
                    (<?= h($ratingLabels[(int) $ratings[$qid]]) ?>)
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="respondent_id" value="<?= (int) $respondent['respondent_id'] ?>">
        <input type="hidden" name="action" value="save">
        <?php foreach ($questions as $q): $qid = (string) $q['question_id']; ?>
            <input type="hidden" name="ratings[<?= h($qid) ?>]" value="<?= h($ratings[$qid]) ?>">
        <?php endforeach; ?>

        <button type="submit" class="btn btn-success">Confirm and save</button>
        <button type="button" class="btn btn-outline-secondary" onclick="history.back()">Go back and edit</button>
    </form>

<?php else: ?>
    <!-- Encoding form -->
    <div class="alert alert-secondary small">
        <strong>Rating scale:</strong> 5 = Strongly Agree, 4 = Agree, 3 = Neither, 2 = Disagree, 1 = Strongly Disagree
    </div>

    <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="respondent_id" value="<?= (int) $respondent['respondent_id'] ?>">
        <input type="hidden" name="action" value="review">

        <?php
        $currentSection = null;
        foreach ($questions as $q):
            $qid = (string) $q['question_id'];
            if ($currentSection !== $q['section_id']):
                if ($currentSection !== null): ?>
                    </div></div>
                <?php endif;
                $currentSection = $q['section_id']; ?>
                <div class="card mb-4">
                    <div class="card-header fw-semibold">Part <?= h($q['section_code']) ?>. <?= h($q['title']) ?></div>
                    <div class="card-body">
            <?php endif; ?>

                        <div class="border-bottom pb-3 mb-3">
                            <p class="mb-2"><?= (int) $q['question_number'] ?>. <?= h($q['question_text']) ?></p>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach ([5, 4, 3, 2, 1] as $value): ?>
                                    <?php $id = "q{$qid}_{$value}"; ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio"
                                               name="ratings[<?= h($qid) ?>]"
                                               id="<?= h($id) ?>" value="<?= $value ?>"
                                               <?= ($ratings[$qid] ?? '') === (string) $value ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="<?= h($id) ?>">
                                            <?= $value ?> <small class="text-muted"><?= h($ratingLabels[$value]) ?></small>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
        <?php endforeach; ?>
                    </div></div>

        <button type="submit" class="btn btn-primary btn-lg">Review answers</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>