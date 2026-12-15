<?php
require_once __DIR__ . '/../../includes/stats.php';

require_login();
$pageTitle = 'Charts';

$result   = build_statistics();
$N        = $result['respondents'];
$rows     = $result['rows'];
$sections = $result['sections'];
$ranking  = $result['ranking'];

// Data for the charts, prepared once in PHP
$chartData = [
    'statementLabels' => array_map(fn ($r) => $r['section_code'] . '.' . $r['number'], $rows),
    'statementText'   => array_map(fn ($r) => $r['section_code'] . '.' . $r['number'] . '  ' . $r['text'], $rows),
    'distribution'    => [
        5 => array_map(fn ($r) => $r['counts'][5], $rows),
        4 => array_map(fn ($r) => $r['counts'][4], $rows),
        3 => array_map(fn ($r) => $r['counts'][3], $rows),
        2 => array_map(fn ($r) => $r['counts'][2], $rows),
        1 => array_map(fn ($r) => $r['counts'][1], $rows),
    ],
    'sectionLabels'   => array_map(fn ($s) => 'Part ' . $s['code'], $sections),
    'sectionTitles'   => array_map(fn ($s) => $s['title'], $sections),
    'sectionMeans'    => array_map(fn ($s) => $s['mean'], $sections),
    'rankLabels'      => array_map(fn ($r) => $r['section_code'] . '.' . $r['number'], $ranking),
    'rankText'        => array_map(fn ($r) => $r['section_code'] . '.' . $r['number'] . '  ' . $r['text'], $ranking),
    'rankMeans'       => array_map(fn ($r) => $r['mean'], $ranking),
];

require __DIR__ . '/../../includes/admin_header.php';
?>

<h1 class="h3 mb-1">Charts</h1>
<p class="text-muted">
    Based on <strong><?= $N ?></strong> complete questionnaire(s). The numbers match the Statistics page.
</p>

<?php if ($N === 0): ?>
    <div class="alert alert-info">
        No complete questionnaires yet. Encode at least one respondent with all 25 answers.
    </div>
<?php else: ?>

    <!-- 1. Response distribution -->
    <div class="card mb-4">
        <div class="card-header fw-semibold">1. Response distribution per statement</div>
        <div class="card-body">
            <p class="small text-muted">Number of respondents who chose each rating for every statement. Hover over a bar to read the full statement.</p>
            <div style="position: relative; height: 760px;">
                <canvas id="distChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 2. Section comparison -->
    <div class="card mb-4">
        <div class="card-header fw-semibold">2. Section comparison (mean score, scale 1 to 5)</div>
        <div class="card-body">
            <p class="small text-muted">Each bar is the mean of the five statements in that part. A higher score means stronger agreement with that part's statements, not necessarily more crime.</p>
            <div style="position: relative; height: 340px;">
                <canvas id="sectionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. Safety concern ranking -->
    <div class="card mb-4">
        <div class="card-header fw-semibold">3. Statement ranking by mean agreement</div>
        <div class="card-body">
            <p class="small text-muted">
                Statements sorted from highest to lowest mean.
                <span class="badge" style="background:#198754">Strongly Agree</span>
                <span class="badge" style="background:#75b798">Agree</span>
                <span class="badge" style="background:#adb5bd">Neither</span>
                <span class="badge" style="background:#fd7e14">Disagree</span>
            </p>
            <div style="position: relative; height: 680px;">
                <canvas id="rankChart"></canvas>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
    <script>
    const data = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;

    // Interpretation colors, matching the Likert ranges
    function bandColor(mean) {
        if (mean >= 4.21) return '#198754';   // Strongly Agree
        if (mean >= 3.41) return '#75b798';   // Agree
        if (mean >= 2.61) return '#adb5bd';   // Neither
        if (mean >= 1.81) return '#fd7e14';   // Disagree
        return '#dc3545';                     // Strongly Disagree
    }

    // 1. Stacked horizontal bars, one row per statement
    const ratingNames = { 5: 'Strongly Agree', 4: 'Agree', 3: 'Neither', 2: 'Disagree', 1: 'Strongly Disagree' };
    const ratingColors = { 5: '#198754', 4: '#75b798', 3: '#adb5bd', 2: '#fd7e14', 1: '#dc3545' };

    new Chart(document.getElementById('distChart'), {
        type: 'bar',
        data: {
            labels: data.statementLabels,
            datasets: [5, 4, 3, 2, 1].map(r => ({
                label: ratingNames[r],
                data: data.distribution[r],
                backgroundColor: ratingColors[r],
                stack: 'responses'
            }))
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true, beginAtZero: true, ticks: { precision: 0 },
                     title: { display: true, text: 'Number of respondents' } },
                y: { stacked: true }
            },
            plugins: {
                tooltip: { callbacks: { title: items => data.statementText[items[0].dataIndex] } }
            }
        }
    });

    // 2. Section means
    new Chart(document.getElementById('sectionChart'), {
        type: 'bar',
        data: {
            labels: data.sectionLabels,
            datasets: [{
                label: 'Section mean',
                data: data.sectionMeans,
                backgroundColor: data.sectionMeans.map(bandColor)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { min: 1, max: 5, title: { display: true, text: 'Mean score' } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: items => data.sectionTitles[items[0].dataIndex] } }
            }
        }
    });

    // 3. Ranking, highest agreement first
    new Chart(document.getElementById('rankChart'), {
        type: 'bar',
        data: {
            labels: data.rankLabels,
            datasets: [{
                label: 'Mean',
                data: data.rankMeans,
                backgroundColor: data.rankMeans.map(bandColor)
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { min: 1, max: 5, title: { display: true, text: 'Mean score' } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: items => data.rankText[items[0].dataIndex] } }
            }
        }
    });
    </script>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>