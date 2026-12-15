<?php
require_once __DIR__ . '/../../includes/geo.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
$pageTitle = 'Study Area Boundary';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $geometry = json_decode($_POST['boundary'] ?? '', true);
    if (!is_valid_polygon_geometry($geometry)) {
        flash_set('danger', 'Draw the boundary as a closed polygon first.');
        redirect('/admin/map/boundary.php');
    }

    $json = json_encode($geometry);
    $existingId = db()->query('SELECT area_id FROM study_areas ORDER BY area_id LIMIT 1')->fetchColumn();

    if ($existingId) {
        db()->prepare('UPDATE study_areas SET area_name = ?, boundary_geojson = ? WHERE area_id = ?')
            ->execute(['Purok Matahimik-1', $json, $existingId]);
    } else {
        db()->prepare('INSERT INTO study_areas (area_name, boundary_geojson) VALUES (?, ?)')
            ->execute(['Purok Matahimik-1', $json]);
    }

    flash_set('success', 'Study area boundary saved.');
    redirect('/admin/map/boundary.php');
}

$current = load_study_area_geometry();

require __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Study Area Boundary</h1>
<p class="text-muted">
    Draw an approximate outline of Purok Matahimik-1 using the polygon tool (top-left of the map).
    Click the last point again to finish. Then click <strong>Save boundary</strong>.
</p>

<div id="map" style="height: 560px;" class="rounded border mb-3"></div>

<form method="post" id="boundaryForm">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="boundary" id="boundaryInput">
    <button type="submit" class="btn btn-primary">Save boundary</button>
    <span class="text-muted small ms-2">
        <?= $current ? 'A boundary is currently saved.' : 'No boundary saved yet.' ?>
    </span>
</form>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
<script>
const existing = <?= json_encode($current, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const map = L.map('map').setView([6.9449, 126.2200], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const drawn = new L.FeatureGroup().addTo(map);

if (existing) {
    const poly = L.polygon(existing.coordinates[0].map(([lng, lat]) => [lat, lng]));
    drawn.addLayer(poly);
    map.fitBounds(poly.getBounds());
}

map.addControl(new L.Control.Draw({
    edit: { featureGroup: drawn },
    draw: {
        polygon: { allowIntersection: false, showArea: false },
        polyline: false, rectangle: false, circle: false, circlemarker: false, marker: false
    }
}));

// Keep only one boundary on the map
map.on(L.Draw.Event.CREATED, e => {
    drawn.clearLayers();
    drawn.addLayer(e.layer);
});

document.getElementById('boundaryForm').addEventListener('submit', e => {
    const features = drawn.toGeoJSON().features;
    if (!features.length) {
        e.preventDefault();
        alert('Draw the boundary first.');
        return;
    }
    document.getElementById('boundaryInput').value = JSON.stringify(features[0].geometry);
});
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>