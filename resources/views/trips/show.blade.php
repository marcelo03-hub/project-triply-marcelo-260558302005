@extends('layouts.app')

@section('title', $trip->nama_perjalanan . ' | Triply')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style>
    .leaflet-popup-content-wrapper {
        border-radius: 1rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        padding: 4px;
    }
</style>
@endpush

@section('content')
    <livewire:trip-detail-manager :trip="$trip" />
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    let routeMapInstance = null;
    let routeLayerGroup = null;

    function renderTripRouteMap(payload) {
        const mapContainer = document.getElementById('routeMap');
        if (!mapContainer || !payload || typeof L === 'undefined') return;

        const baseLat = Number(payload.baseLat);
        const baseLng = Number(payload.baseLng);
        const destinationName = payload.destinationName || '';
        const waypoints = Array.isArray(payload.waypoints) ? payload.waypoints : [];

        if (!routeMapInstance) {
            routeMapInstance = L.map('routeMap', {
                scrollWheelZoom: false
            }).setView([baseLat, baseLng], 11);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(routeMapInstance);

            routeLayerGroup = L.layerGroup().addTo(routeMapInstance);
        } else {
            routeLayerGroup.clearLayers();
        }

        const bounds = [[baseLat, baseLng]];

        const destIcon = L.divIcon({
            className: 'dest-pin',
            html: `<div style="background-color: #047857; color: white; border-radius: 9999px; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3); border: 3px solid white; font-size: 18px;">📍</div>`,
            iconSize: [38, 38],
            iconAnchor: [19, 38],
            popupAnchor: [0, -38]
        });

        const destPopup = document.createElement('div');
        destPopup.style.padding = '4px';
        destPopup.style.fontFamily = 'inherit';
        const destLabel = document.createElement('span');
        destLabel.style.fontSize = '10px';
        destLabel.style.fontWeight = '800';
        destLabel.style.color = '#047857';
        destLabel.style.textTransform = 'uppercase';
        destLabel.textContent = 'Destinasi Utama';
        const destTitle = document.createElement('h4');
        destTitle.style.fontWeight = '800';
        destTitle.style.fontSize = '14px';
        destTitle.style.color = '#0f172a';
        destTitle.style.marginTop = '2px';
        destTitle.textContent = destinationName;
        destPopup.appendChild(destLabel);
        destPopup.appendChild(destTitle);

        L.marker([baseLat, baseLng], { icon: destIcon })
            .addTo(routeLayerGroup)
            .bindPopup(destPopup);

        const polylineCoords = [[baseLat, baseLng]];

        waypoints.forEach((wp) => {
            bounds.push([wp.lat, wp.lng]);
            polylineCoords.push([wp.lat, wp.lng]);

            const wpIcon = L.divIcon({
                className: 'wp-pin',
                html: `<div style="background-color: #2563eb; color: white; border-radius: 9999px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2); border: 2px solid white; font-size: 11px; font-weight: 800;">${Number(wp.hari) || 1}</div>`,
                iconSize: [30, 30],
                iconAnchor: [15, 30],
                popupAnchor: [0, -30]
            });

            const wpPopup = document.createElement('div');
            wpPopup.style.padding = '4px';
            wpPopup.style.fontFamily = 'inherit';

            const wpMeta = document.createElement('span');
            wpMeta.style.fontSize = '10px';
            wpMeta.style.fontWeight = '800';
            wpMeta.style.color = '#2563eb';
            wpMeta.textContent = `HARI KE-${wp.hari} • ${wp.waktu}`;

            const wpTitle = document.createElement('h4');
            wpTitle.style.fontWeight = '800';
            wpTitle.style.fontSize = '13px';
            wpTitle.style.color = '#0f172a';
            wpTitle.style.marginTop = '2px';
            wpTitle.textContent = wp.kegiatan;

            const wpLoc = document.createElement('p');
            wpLoc.style.fontSize = '11px';
            wpLoc.style.color = '#64748b';
            wpLoc.style.marginTop = '2px';
            wpLoc.textContent = '📍 ' + wp.lokasi;

            wpPopup.appendChild(wpMeta);
            wpPopup.appendChild(wpTitle);
            wpPopup.appendChild(wpLoc);

            L.marker([wp.lat, wp.lng], { icon: wpIcon })
                .addTo(routeLayerGroup)
                .bindPopup(wpPopup);
        });

        if (polylineCoords.length > 1) {
            L.polyline(polylineCoords, {
                color: '#059669',
                weight: 4,
                opacity: 0.8,
                dashArray: '8, 8',
                lineJoin: 'round'
            }).addTo(routeLayerGroup);
        }

        routeMapInstance.invalidateSize();
        if (bounds.length > 1) {
            routeMapInstance.fitBounds(bounds, { padding: [40, 40] });
        } else {
            routeMapInstance.setView([baseLat, baseLng], 11);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const mapTab = document.getElementById('tabContent-map');
        if (mapTab && !mapTab.classList.contains('hidden') && window.__triplyMapPayload) {
            setTimeout(() => renderTripRouteMap(window.__triplyMapPayload), 150);
        }
    });

    document.addEventListener('livewire:init', () => {
        Livewire.on('trip-map-refresh', ({ payload }) => {
            window.__triplyMapPayload = payload;
            setTimeout(() => {
                const mapTab = document.getElementById('tabContent-map');
                if (mapTab && !mapTab.classList.contains('hidden')) {
                    renderTripRouteMap(payload);
                }
            }, 150);
        });
    });

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('#copyShareLinkBtn');
        if (!btn) return;
        const input = document.getElementById('shareLinkInput');
        if (!input) return;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(input.value);
            } else {
                input.select();
                input.setSelectionRange(0, 99999);
                document.execCommand('copy');
            }
            const originalText = btn.innerText;
            btn.innerText = '✅ Link Tersalin!';
            setTimeout(() => {
                btn.innerText = originalText;
            }, 2000);
        } catch (err) {
            console.error('Copy share link failed:', err);
        }
    });
</script>
@endpush
