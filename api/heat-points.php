<?php
require_once __DIR__ . '/../includes/functions.php';

require_login();
header('Content-Type: application/json; charset=utf-8');

$rows = db()->query(
    'SELECT home_lat, home_lng FROM respondents
     WHERE home_lat IS NOT NULL AND home_lng IS NOT NULL'
)->fetchAll();

echo json_encode(array_map(
    fn ($r) => [(float) $r['home_lat'], (float) $r['home_lng'], 1],
    $rows
));