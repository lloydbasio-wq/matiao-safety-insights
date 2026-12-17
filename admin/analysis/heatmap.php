<?php
require_once __DIR__ . '/../../includes/functions.php';

require_login();
$pageTitle = 'Heatmap';

require __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Response heatmap</h1>
<p class="text-muted">Each point is one resident's marked home location. Visible to administrators only.</p>

<div id="heat" style="height: 600px;" class="rounded border mb-3"></div>
<div id="count" class="small text-muted"></div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script>
const heatMap = L.map('heat').setView([6.9449, 126.2200], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(heatMap);

fetch('<?= BASE_URL ?>/api/heat-points.php')
    .then(r => r.json())
    .then(points => {
        document.getElementById('count').textContent = points.length + ' pinned response(s).';
        if (!points.length) return;
        L.heatLayer(points, { radius: 25, blur: 20, maxZoom: 17 }).addTo(heatMap);
        heatMap.fitBounds(points.map(p => [p[0], p[1]]), { padding: [30, 30] });
    });
</script>
<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>