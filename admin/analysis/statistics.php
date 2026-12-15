<?php
require_once __DIR__ . '/../../includes/stats.php';

require_login();
$pageTitle = 'Statistics';

$result    = build_statistics();
$N         = $result['respondents'];
$rows      = $result['rows'];
$sections  = $result['sections'];
$ranking   = $result['ranking'];

require __DIR__ . '/../../includes/admin_header.php';
?>

<h1 class="h3 mb-1">Statistics</h1>
<p class="text-muted">
    Based on <strong><?= $N ?></strong> complete questionnaire(s).
    Incomplete questionnaires are excluded.
</p>

<?php if ($N === 0): ?>
    <div class="alert alert-info">
        No complete questionnaires yet. Encode at least one respondent with all 25 answers.
    </div>
<?php else: ?>

    <!-- Section results -->
    <h2 class="h5 mt-4">Section results</h2>
    <div class="table-responsive">
    <table class="table table-bordered bg-white align-middle">
        <thead>
            <tr><th>Part</th><th>Section</th><th>Section mean</th><th>Interpretation</th></tr>
        </thead>
        <tbody>
        <?php foreach ($sections as $s): ?>
            <tr>
                <td><?= h($s['code']) ?></td>
                <td><?= h($s['title']) ?></td>
                <td><?= number_format($s['mean'], 2) ?></td>
                <td><?= h($s['label']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Ranking -->
    <h2 class="h5 mt-4">Statement ranking (highest agreement first)</h2>
    <div class="table-responsive">
    <table class="table table-bordered bg-white align-middle">
        <thead>
            <tr><th>Rank</th><th>Part</th><th>No.</th><th>Statement</th><th>Mean</th><th>Interpretation</th></tr>
        </thead>
        <tbody>
        <?php foreach ($ranking as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= h($r['section_code']) ?></td>
                <td><?= $r['number'] ?></td>
                <td><?= h($r['text']) ?></td>
                <td><?= number_format($r['mean'], 2) ?></td>
                <td><?= h($r['label']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Detailed statistics -->
    <h2 class="h5 mt-4">Detailed results per statement</h2>
    <p class="small text-muted">
        Each cell shows the number of respondents and the percentage, for example "3 (12.0%)".
        SD is the sample standard deviation.
    </p>
    <div class="table-responsive">
    <table class="table table-bordered table-sm bg-white align-middle small">
        <thead>
            <tr>
                <th>Part</th><th>No.</th><th style="min-width:280px">Statement</th>
                <th>Strongly Agree (5)</th><th>Agree (4)</th><th>Neither (3)</th>
                <th>Disagree (2)</th><th>Strongly Disagree (1)</th>
                <th>N</th><th>Mean</th><th>SD</th><th>Interpretation</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['section_code']) ?></td>
                <td><?= $r['number'] ?></td>
                <td><?= h($r['text']) ?></td>
                <?php foreach ([5, 4, 3, 2, 1] as $rating): ?>
                    <td><?= $r['counts'][$rating] ?> (<?= number_format($r['pct'][$rating], 1) ?>%)</td>
                <?php endforeach; ?>
                <td><?= $r['N'] ?></td>
                <td><?= number_format($r['mean'], 2) ?></td>
                <td><?= number_format($r['sd'], 2) ?></td>
                <td><?= h($r['label']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>