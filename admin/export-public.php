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
file_put_contents("$dir/study-area.json", json_encode(load_study_area_geometry()));

echo 'Exported ' . $stats['respondents'] . ' respondents to docs/data. Commit and push to update the site.';