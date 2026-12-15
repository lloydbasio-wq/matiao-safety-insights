<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/** Checks that a value is a valid GeoJSON Polygon (coordinates are [longitude, latitude]). */
function is_valid_polygon_geometry(mixed $g): bool
{
    if (!is_array($g) || ($g['type'] ?? '') !== 'Polygon' || empty($g['coordinates'][0])) {
        return false;
    }

    $ring = $g['coordinates'][0];
    if (!is_array($ring) || count($ring) < 4) {
        return false;
    }

    foreach ($ring as $pt) {
        if (!is_array($pt) || count($pt) < 2 || !is_numeric($pt[0]) || !is_numeric($pt[1])) {
            return false;
        }
        if (abs((float) $pt[0]) > 180 || abs((float) $pt[1]) > 90) {
            return false;
        }
    }

    return true;
}

/** Returns the saved study-area geometry, or null if none has been saved. */
function load_study_area_geometry(): ?array
{
    $json = db()->query('SELECT boundary_geojson FROM study_areas ORDER BY area_id LIMIT 1')->fetchColumn();
    if (!$json) {
        return null;
    }

    $geometry = json_decode((string) $json, true);
    return is_valid_polygon_geometry($geometry) ? $geometry : null;
}

/** Converts GeoJSON [lng, lat] pairs to the [lat, lng] pairs Overpass expects. */
function polygon_to_latlng(array $geometry): array
{
    return array_map(fn ($p) => [(float) $p[1], (float) $p[0]], $geometry['coordinates'][0]);
}