import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-stop-map]').forEach((element) => {
        const latInput = document.getElementById(element.dataset.latInput);
        const lngInput = document.getElementById(element.dataset.lngInput);
        const statusInput = document.getElementById(element.dataset.statusInput);
        const initialLat = parseFloat(element.dataset.lat || '');
        const initialLng = parseFloat(element.dataset.lng || '');
        const center = Number.isFinite(initialLat) && Number.isFinite(initialLng)
            ? [initialLat, initialLng]
            : [52.52, 13.405];

        const map = L.map(element).setView(center, 13);
        L.tileLayer(element.dataset.tileUrl, {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        let marker = null;
        const setMarker = (lat, lng, pinned) => {
            if (latInput) latInput.value = Number(lat).toFixed(7);
            if (lngInput) lngInput.value = Number(lng).toFixed(7);
            if (pinned && statusInput) statusInput.value = 'pinned';
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    setMarker(pos.lat, pos.lng, true);
                });
            }
        };

        if (Number.isFinite(initialLat) && Number.isFinite(initialLng)) {
            setMarker(initialLat, initialLng, false);
        }

        map.on('click', (event) => setMarker(event.latlng.lat, event.latlng.lng, true));

        [latInput, lngInput].forEach((input) => {
            input?.addEventListener('change', () => {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    setMarker(lat, lng, false);
                    map.setView([lat, lng], Math.max(map.getZoom(), 13));
                }
            });
        });
    });
});
