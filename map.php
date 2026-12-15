<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Study Area Map | Matiao Safety Insights</title>
    <script>
        (function () {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link href="/matiao-safety-insights/assets/css/style.css" rel="stylesheet">
    <script src="/matiao-safety-insights/assets/js/theme.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h3">Study Area Map</h1>
    <p class="text-muted">
        The outlined area is the approximate study boundary of Purok Matahimik-1, Barangay Matiao, Mati City.
    </p>
    <div id="map" style="height: 70vh;"></div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([6.9449, 126.2200], 15);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

fetch('/matiao-safety-insights/api/study-area.php')
    .then(r => r.json())
    .then(geometry => {
        if (!geometry) return;
        const area = L.polygon(
            geometry.coordinates[0].map(([lng, lat]) => [lat, lng]),
            { color: '#13315c', weight: 2, fillOpacity: 0.1 }
        ).addTo(map);
        map.fitBounds(area.getBounds());
    });
</script>
</body>
</html>