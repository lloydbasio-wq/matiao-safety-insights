<?php
require_once __DIR__ . '/../includes/stats.php';
require_once __DIR__ . '/../includes/geo.php';

require_login();

$stats = build_statistics();

if ($stats['respondents'] === 0) {
    exit('No complete questionnaires yet. Nothing was exported.');
}

$dir = __DIR__ . '/../docs/data';
if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
    exit('Could not create the docs/data folder.');
}

// Aggregated results only: no respondent codes, no individual answers
$public = [
    'generated'   => date('d M Y'),
    'respondents' => $stats['respondents'],
    'sections'    => $stats['sections'],
    'ranking'     => array_map(fn ($r) => $r['section_code'] . '.' . $r['number'], $stats['ranking']),
    'statements'  => array_map(fn ($r) => [
        'code'   => $r['section_code'] . '.' . $r['number'],
        'text'   => $r['text'],
        'counts' => $r['counts'],
        'pct'    => array_map(fn ($p) => round($p, 1), $r['pct']),
        'N'      => $r['N'],
        'mean'   => $r['mean'],
        'sd'     => $r['sd'],
        'label'  => $r['label'],
    ], $stats['rows']),
];

file_put_contents("$dir/statistics.json", json_encode($public, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents("$dir/study-area.json", json_encode(null));

// Purok-level public data. Counts below 3 are hidden. Only puroks with a placed centre appear on the map.
$purokRows = db()->prepare(
    'SELECT p.name, p.family_heads, p.centre_lat, p.centre_lng,
            COUNT(r.respondent_id) AS responses
     FROM puroks p
     LEFT JOIN respondents r ON r.purok_id = p.purok_id
       AND r.respondent_id IN (
           SELECT respondent_id FROM survey_answers
           GROUP BY respondent_id HAVING COUNT(*) = ?
       )
     GROUP BY p.purok_id, p.name, p.family_heads, p.centre_lat, p.centre_lng
     ORDER BY p.name'
);
$purokRows->execute([total_questions()]);

$purokTable = [];
$purokHeat  = [];
foreach ($purokRows->fetchAll() as $row) {
    $count = (int) $row['responses'];

    // 0 = none, null = fewer than 3 (hidden), otherwise the exact count
    $shown = $count === 0 ? 0 : ($count < 3 ? null : $count);

    $purokTable[] = [
        'name'         => $row['name'],
        'family_heads' => (int) $row['family_heads'],
        'responses'    => $shown,
    ];

    if ($count >= 3 && $row['centre_lat'] !== null) {
        $purokHeat[] = [(float) $row['centre_lat'], (float) $row['centre_lng'], $count];
    }
}

file_put_contents("$dir/puroks.json", json_encode($purokTable, JSON_UNESCAPED_UNICODE));
file_put_contents("$dir/purok-heat.json", json_encode($purokHeat));

echo 'Exported ' . $stats['respondents'] . ' respondents to docs/data. Commit and push to update the site.';