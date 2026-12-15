<?php
declare(strict_types=1);

require_once __DIR__ . '/stats.php';

/** Collects everything a report needs, from the same source as the Statistics page. */
function report_context(): array
{
    return [
        'generated' => date('d M Y, H:i'),
        'stats'     => build_statistics(),
    ];
}

/** Records each generated report in the generated_reports table. */
function log_report(string $type, int $adminId, int $respondents): void
{
    db()->prepare(
        'INSERT INTO generated_reports (report_type, respondent_count, admin_id) VALUES (?, ?, ?)'
    )->execute([$type, $respondents, $adminId]);
}

/**
 * Builds the report as HTML. Used for the PDF (mode 'pdf') and the
 * printable page (mode 'print'). Dompdf supports only basic CSS,
 * so the styles below are kept simple.
 */
function report_html(array $ctx, string $mode): string
{
    $s          = $ctx['stats'];
    $N          = $s['respondents'];
    $isPrint    = $mode === 'print';
    $ratingKeys = [5, 4, 3, 2, 1];

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Survey Results | Matiao Safety Insights</title>
<style>
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #222; }
    h1 { font-size: 16px; margin: 0 0 4px; }
    h2 { font-size: 12px; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 2px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    th, td { border: 1px solid #888; padding: 3px 4px; vertical-align: top; }
    th { background: #e9ecef; text-align: left; }
    td.num { text-align: center; }
    .muted { color: #666; }
    .note { border: 1px solid #bbb; background: #f8f9fa; padding: 6px; font-size: 9px; }
    <?php if ($isPrint): ?>
    @page { size: A4 landscape; margin: 12mm; }
    @media print { .no-print { display: none; } }
    <?php endif; ?>
</style>
</head>
<body>

<?php if ($isPrint): ?>
<div class="no-print" style="margin-bottom: 12px;">
    <button onclick="window.print()">Print or save as PDF</button>
</div>
<?php endif; ?>

<h1>Matiao Safety Insights: Survey Results</h1>
<p class="muted">
    Purok Matahimik-1, Barangay Matiao, Mati City, Davao Oriental<br>
    Based on <?= $N ?> complete questionnaire(s). Generated <?= h($ctx['generated']) ?>.
</p>

<p class="note">
    These results describe residents' perceptions and reported experiences from a survey.
    They are not official crime statistics. Each part is reported separately, and the parts
    should not be combined into one crime score.
</p>

<?php if ($N === 0): ?>
    <p>No complete questionnaires yet.</p>
<?php else: ?>

<h2>Section results</h2>
<table>
    <tr><th>Part</th><th>Section</th><th>Mean</th><th>Interpretation</th></tr>
    <?php foreach ($s['sections'] as $sec): ?>
    <tr>
        <td><?= h($sec['code']) ?></td>
        <td><?= h($sec['title']) ?></td>
        <td class="num"><?= number_format($sec['mean'], 2) ?></td>
        <td><?= h($sec['label']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>Statement results</h2>
<p class="muted">
    Columns 5 to 1 show the number of respondents who chose each rating (and the percentage),
    where 5 = Strongly Agree and 1 = Strongly Disagree. SD is the sample standard deviation.
</p>
<table>
    <tr>
        <th>Part</th><th>No.</th><th>Statement</th>
        <th>5</th><th>4</th><th>3</th><th>2</th><th>1</th>
        <th>N</th><th>Mean</th><th>SD</th><th>Interpretation</th>
    </tr>
    <?php foreach ($s['rows'] as $r): ?>
    <tr>
        <td><?= h($r['section_code']) ?></td>
        <td class="num"><?= $r['number'] ?></td>
        <td><?= h($r['text']) ?></td>
        <?php foreach ($ratingKeys as $k): ?>
        <td class="num"><?= $r['counts'][$k] ?> (<?= number_format($r['pct'][$k], 1) ?>%)</td>
        <?php endforeach; ?>
        <td class="num"><?= $r['N'] ?></td>
        <td class="num"><?= number_format($r['mean'], 2) ?></td>
        <td class="num"><?= number_format($r['sd'], 2) ?></td>
        <td><?= h($r['label']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>Statement ranking (highest agreement first)</h2>
<table>
    <tr><th>Rank</th><th>Part</th><th>No.</th><th>Statement</th><th>Mean</th><th>Interpretation</th></tr>
    <?php foreach ($s['ranking'] as $i => $r): ?>
    <tr>
        <td class="num"><?= $i + 1 ?></td>
        <td><?= h($r['section_code']) ?></td>
        <td class="num"><?= $r['number'] ?></td>
        <td><?= h($r['text']) ?></td>
        <td class="num"><?= number_format($r['mean'], 2) ?></td>
        <td><?= h($r['label']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>Method</h2>
<p class="muted">
    Only questionnaires with all 25 answers are included. Mean and standard deviation are calculated
    from the 1 to 5 ratings. The standard deviation is the sample version (divides by N minus 1).
    Interpretation ranges: 4.21 to 5.00 Strongly Agree; 3.41 to 4.20 Agree; 2.61 to 3.40 Neither
    Agree nor Disagree; 1.81 to 2.60 Disagree; 1.00 to 1.80 Strongly Disagree.
</p>

<?php endif; ?>
</body>
</html>
<?php
    return ob_get_clean();
}