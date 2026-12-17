<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/resident_auth.php';

$residentId = require_resident();
$pageTitle  = 'Community Safety Survey';

// Approximate bounding box around Mati City. Verify it covers Barangay Matiao, then adjust if needed.
const PIN_LAT_MIN = 6.80;
const PIN_LAT_MAX = 7.10;
const PIN_LNG_MIN = 126.10;
const PIN_LNG_MAX = 126.40;

$check = db()->prepare('SELECT respondent_id FROM respondents WHERE resident_id = ?');
$check->execute([$residentId]);
$alreadyAnswered = (bool) $check->fetch();

$questions = db()->query(
    'SELECT q.question_id, q.question_number, q.question_text, s.section_id, s.section_code, s.title
     FROM survey_questions q
     JOIN survey_sections s ON s.section_id = q.section_id
     ORDER BY s.section_id, q.question_number'
)->fetchAll();

$puroks   = db()->query('SELECT purok_id, name FROM puroks ORDER BY name')->fetchAll();
$purokIds = array_map('intval', array_column($puroks, 'purok_id'));
$errors   = [];
$saved    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyAnswered) {
    csrf_verify();

    $purokId = (int) ($_POST['purok_id'] ?? 0);
    $lat     = filter_var($_POST['home_lat'] ?? '', FILTER_VALIDATE_FLOAT);
    $lng     = filter_var($_POST['home_lng'] ?? '', FILTER_VALIDATE_FLOAT);
    $ratings = is_array($_POST['ratings'] ?? null) ? $_POST['ratings'] : [];

    if (!in_array($purokId, $purokIds, true)) {
        $errors[] = 'Choose your purok.';
    }
    if ($lat === false || $lng === false
        || $lat < PIN_LAT_MIN || $lat > PIN_LAT_MAX
        || $lng < PIN_LNG_MIN || $lng > PIN_LNG_MAX) {
        $errors[] = 'Click the map to mark where you live, inside the study area.';
    }
    foreach ($questions as $q) {
        $value = $ratings[$q['question_id']] ?? '';
        if (!in_array($value, ['1', '2', '3', '4', '5'], true)) {
            $errors[] = "Part {$q['section_code']}, statement {$q['question_number']} needs a rating.";
        }
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $code = 'W' . str_pad((string) $residentId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare(
                'INSERT INTO respondents
                    (respondent_code, age_eligible, consent_confirmed, entry_date, purok_id, resident_id, home_lat, home_lng)
                 VALUES (?, 1, 1, CURDATE(), ?, ?, ?, ?)'
            )->execute([$code, $purokId, $residentId, $lat, $lng]);

            $respondentId = (int) $pdo->lastInsertId();
            $insert = $pdo->prepare('INSERT INTO survey_answers (respondent_id, question_id, rating) VALUES (?, ?, ?)');
            foreach ($questions as $q) {
                $insert->execute([$respondentId, $q['question_id'], (int) $ratings[$q['question_id']]]);
            }

            $pdo->commit();
            $saved = true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Resident survey save failed: ' . $e->getMessage());
            $errors[] = 'Your answers could not be saved. If you already answered, you cannot answer again.';
        }
    }
}

$bySection = [];
foreach ($questions as $q) {
    $bySection[$q['section_code']]['title'] = $q['title'];
    $bySection[$q['section_code']]['items'][] = $q;
}

$ratingLabels = [5 => 'Strongly Agree', 4 => 'Agree', 3 => 'Neither', 2 => 'Disagree', 1 => 'Strongly Disagree'];
?>
<?php require __DIR__ . '/../includes/resident_head.php'; ?>
<body>
<div class="container py-4" style="max-width: 920px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Community Safety Survey</h1>
        <div>
            <button id="theme-toggle" type="button" class="theme-toggle me-2" aria-label="Switch theme"></button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/resident/logout.php">Log out</a>
        </div>
    </div>

    <?php if ($saved): ?>
        <div class="alert alert-success">Thank you. Your answers have been recorded anonymously.</div>
    <?php elseif ($alreadyAnswered): ?>
        <div class="alert alert-info">You have already answered this survey. Thank you for taking part.</div>
    <?php else: ?>

        <p class="text-muted">Your answers are anonymous. Choose your purok, mark your home on the map, then answer all 25 statements.</p>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-danger"><?= h($e) ?></div>
        <?php endforeach; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

            <div class="card card-body mb-4">
                <label class="form-label" for="purok_id">Your purok</label>
                <select class="form-select" id="purok_id" name="purok_id" required>
                    <option value="">Select your purok</option>
                    <?php foreach ($puroks as $p): ?>
                        <option value="<?= (int) $p['purok_id'] ?>"><?= h($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="card card-body mb-4">
                <?php require __DIR__ . '/../includes/pin_picker.php'; ?>
            </div>

            <?php foreach ($bySection as $code => $section): ?>
                <div class="card mb-4">
                    <div class="card-header">Part <?= h($code) ?>. <?= h($section['title']) ?></div>
                    <div class="card-body">
                        <?php foreach ($section['items'] as $q): ?>
                            <div class="border-bottom pb-3 mb-3">
                                <p class="mb-2"><?= (int) $q['question_number'] ?>. <?= h($q['question_text']) ?></p>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach ([5, 4, 3, 2, 1] as $value): $id = "q{$q['question_id']}_{$value}"; ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                   name="ratings[<?= (int) $q['question_id'] ?>]"
                                                   id="<?= h($id) ?>" value="<?= $value ?>">
                                            <label class="form-check-label" for="<?= h($id) ?>">
                                                <?= $value ?> <small class="text-muted"><?= h($ratingLabels[$value]) ?></small>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <button class="btn btn-primary btn-lg">Submit answers</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>