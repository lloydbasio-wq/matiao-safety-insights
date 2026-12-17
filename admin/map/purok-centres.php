<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_login();
$pageTitle = 'Purok Centres';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $purokId = (int) ($_POST['purok_id'] ?? 0);
    $lat = filter_var($_POST['lat'] ?? '', FILTER_VALIDATE_FLOAT);
    $lng = filter_var($_POST['lng'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($purokId > 0 && $lat !== false && $lng !== false && abs($lat) <= 90 && abs($lng) <= 180) {
        db()->prepare('UPDATE puroks SET centre_lat = ?, centre_lng = ? WHERE purok_id = ?')
            ->execute([$lat, $lng, $purokId]);
        flash_set('success', 'Purok centre saved.');
    } else {
        flash_set('danger', 'Choose a purok, then click the map to place its centre.');
    }
    redirect('/admin/map/purok-centres.php');
}

$puroks = db()->query('SELECT purok_id, name, centre_lat, centre_lng FROM puroks ORDER BY name')->fetchAll();

$placed = [];
foreach ($puroks as $p) {
    if ($p['centre_lat'] !== null) {
        $placed[] = ['name' => $p['name'], 'lat' => (float) $p['centre_lat'], 'lng' => (float) $p['centre_lng']];
    }
}

require __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Purok centres</h1>
<p class="text-muted">
    Choose a purok, then click where its centre is on the map and save. Each purok needs one centre before it appears on the public map.
    Check each one against the barangay's official map. <?= count($placed) ?> of <?= count($puroks) ?> placed.
</p>

<form method="post" class="card card-body mb-3" id="centreForm">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label" for="purok_id">Purok</label>
            <select class="form-select" id="purok_id" name="purok_id" required>
                <option value="">Select a purok</option>
                <?php foreach ($puroks as $p): ?>
                    <option value="<?= (int) $p['purok_id'] ?>"><?= h($p['name']) ?><?= $p['centre_lat'] === null ? '' : ' (placed)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <div class="small text-muted" id="coordStatus">No centre selected yet.</div>
            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lng" id="lng">
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">Save centre</button>
        </div>
    </div>
</form>

<div id="centreMap" style="height: 560px;" class="rounded border mb-4"></div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const placed = <?= json_encode($placed, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const centreMap = L.map('centreMap').setView([6.9449, 126.22], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(centreMap);

// Existing centres, shown as grey dots
placed.forEach(p => {
    L.circleMarker([p.lat, p.lng], { radius: 6, color: '#6b6f8a', fillColor: '#6b6f8a', fillOpacity: 0.8 })
        .bindTooltip(p.name)
        .addTo(centreMap);
});

// The centre being placed now, shown as a draggable marker
let current = null;
centreMap.on('click', e => {
    const { lat, lng } = e.latlng;
    if (current) current.setLatLng(e.latlng); else current = L.marker(e.latlng, { draggable: true }).addTo(centreMap);
    current.on('dragend', () => setCoords(current.getLatLng()));
    setCoords(e.latlng);
});

function setCoords(latlng) {
    document.getElementById('lat').value = latlng.lat.toFixed(6);
    document.getElementById('lng').value = latlng.lng.toFixed(6);
    document.getElementById('coordStatus').textContent =
        'Centre set to ' + latlng.lat.toFixed(6) + ', ' + latlng.lng.toFixed(6) + '. Drag the marker to adjust.';
}

document.getElementById('centreForm').addEventListener('submit', e => {
    if (!document.getElementById('lat').value) {
        e.preventDefault();
        alert('Click the map to place the centre first.');
    }
});
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>