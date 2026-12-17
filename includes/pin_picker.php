<?php
// Usage: include this where the survey form is. It creates hidden fields home_lat and home_lng.
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<p class="form-label mb-1">Click on the map to mark where you live <span class="text-danger">*</span></p>
<div id="pin-map" style="height: 380px;" class="rounded border mb-2"></div>
<input type="hidden" name="home_lat" id="home_lat">
<input type="hidden" name="home_lng" id="home_lng">
<div id="pin-status" class="small text-muted mb-3">No location selected yet.</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const pinMap = L.map('pin-map').setView([6.9449, 126.2200], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(pinMap);

let pin = null;
pinMap.on('click', e => {
    const lat = e.latlng.lat.toFixed(6);
    const lng = e.latlng.lng.toFixed(6);
    if (pin) pin.setLatLng(e.latlng); else pin = L.marker(e.latlng).addTo(pinMap);
    document.getElementById('home_lat').value = lat;
    document.getElementById('home_lng').value = lng;
    document.getElementById('pin-status').textContent = 'Location selected.';
});

// Block submission until a pin is placed
document.querySelector('form')?.addEventListener('submit', e => {
    if (!document.getElementById('home_lat').value) {
        e.preventDefault();
        alert('Please click the map to mark where you live.');
    }
});
</script>