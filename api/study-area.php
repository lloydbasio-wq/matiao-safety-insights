<?php
require_once __DIR__ . '/../includes/geo.php';

header('Content-Type: application/json; charset=utf-8');
echo json_encode(load_study_area_geometry());