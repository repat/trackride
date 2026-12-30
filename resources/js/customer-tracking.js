import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-tracking-root]');
    if (!root) return;

    const url = root.dataset.url;
    const tileUrl = root.dataset.tileUrl;
    let timer = null;
    let map = null;
    let marker = null;

    const render = (data) => {
        const setText = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value ?? '';
        };

        const statusLabels = {
            scheduled: 'Scheduled',
            waiting: 'We are on our way later today',
            en_route: 'Your appointment is next — driver is travelling to you',
            arrived: 'Your driver has arrived',
            completed: 'Completed',
            skipped: 'Skipped',
            cancelled: 'Cancelled',
            expired: 'This link has expired',
        };

        setText('tracking-status', statusLabels[data.status] ?? data.status);
        const isFinal = ['completed', 'skipped', 'cancelled', 'expired'].includes(data.status);
        setText('tracking-queue', isFinal || data.stops_remaining === null || data.stops_remaining === undefined
            ? ''
            : data.stops_remaining === 0
                ? 'You are next.'
                : `${data.stops_remaining} appointment${data.stops_remaining === 1 ? '' : 's'} before yours.`);
        setText('tracking-eta', data.estimated_arrival
            ? `Estimated arrival: ${new Date(data.estimated_arrival.earliest).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })} – ${new Date(data.estimated_arrival.latest).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
            : '');
        setText('tracking-updated', data.last_updated_at
            ? `Last updated ${new Date(data.last_updated_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`
            : '');

        const mapBox = document.getElementById('tracking-map');
        if (mapBox && data.location && tileUrl) {
            mapBox.style.display = '';
            if (!map) {
                map = L.map(mapBox).setView([data.location.latitude, data.location.longitude], 15);
                L.tileLayer(tileUrl, {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(map);
                marker = L.marker([data.location.latitude, data.location.longitude]).addTo(map);
            } else {
                marker.setLatLng([data.location.latitude, data.location.longitude]);
                map.panTo([data.location.latitude, data.location.longitude]);
            }
        } else if (mapBox) {
            // No authorized location (e.g. after arrival/completion): hide the map
            // entirely rather than showing a stale last position.
            mapBox.style.display = 'none';
        }

        const delay = (data.poll_after_seconds ?? 60) * 1000;
        if (delay > 0) {
            timer = setTimeout(poll, delay);
        }
    };

    const poll = async () => {
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            render(data);
        } catch {
            timer = setTimeout(poll, 15000);
        }
    };

    poll();
});
