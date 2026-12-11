@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    // Tab switching logic
    let routeMapInstance = null;

    function switchTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-emerald-700', 'text-white', 'shadow-xs');
            btn.classList.add('bg-white', 'text-slate-600', 'border-transparent');
            btn.setAttribute('aria-selected', 'false');
        });

        const selectedContent = document.getElementById('tabContent-' + tabName);
        const selectedBtn = document.getElementById('tabBtn-' + tabName);

        if (selectedContent) {
            selectedContent.classList.remove('hidden');
        }
        if (selectedBtn) {
            selectedBtn.classList.remove('bg-white', 'text-slate-600', 'border-transparent');
            selectedBtn.classList.add('bg-emerald-700', 'text-white', 'shadow-xs');
            selectedBtn.setAttribute('aria-selected', 'true');
        }

        // Initialize or invalidate route map on tab switch
        if (tabName === 'map') {
            setTimeout(initRouteMap, 150);
        }
    }

    // Leaflet Route Map initialization
    function initRouteMap() {
        const mapContainer = document.getElementById('routeMap');
        if (!mapContainer) return;

        if (routeMapInstance) {
            routeMapInstance.invalidateSize();
            return;
        }

        @php
            $baseLat = $destination ? $destination->display_latitude : -8.409518;
            $baseLng = $destination ? $destination->display_longitude : 115.188919;
            $waypoints = [];
            foreach($trip->itineraries as $idx => $itn) {
                // Generate slight offset coordinates if item doesn't have exact lat/lng
                $latOffset = ($itn->latitude !== null) ? (float)$itn->latitude : $baseLat + (($idx % 4 + 1) * 0.02 * (($idx % 2 === 0) ? 1 : -1));
                $lngOffset = ($itn->longitude !== null) ? (float)$itn->longitude : $baseLng + (($idx % 3 + 1) * 0.02 * (($idx % 2 !== 0) ? 1 : -1));

                $waypoints[] = [
                    'id' => $itn->id,
                    'hari' => $itn->hari_ke,
                    'waktu' => $itn->waktu ?: 'Jadwal Hari ke-' . $itn->hari_ke,
                    'kegiatan' => $itn->kegiatan,
                    'lokasi' => $itn->lokasi ?: $trip->destinasi,
                    'biaya' => (float) $itn->estimasi_biaya,
                    'lat' => (float) $latOffset,
                    'lng' => (float) $lngOffset,
                ];
            }
        @endphp

        const baseLat = {{ $baseLat }};
        const baseLng = {{ $baseLng }};
        const destinationName = @json($trip->destinasi);
        const waypoints = @json($waypoints);

        routeMapInstance = L.map('routeMap', {
            scrollWheelZoom: false
        }).setView([baseLat, baseLng], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(routeMapInstance);

        const bounds = [];
        bounds.push([baseLat, baseLng]);

        // Main destination marker
        const destIcon = L.divIcon({
            className: 'dest-pin',
            html: `
                <div style="background-color: #047857; color: white; border-radius: 9999px; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3); border: 3px solid white; font-size: 18px;">
                    📍
                </div>
            `,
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
            .addTo(routeMapInstance)
            .bindPopup(destPopup);

        // Waypoints markers & polyline path
        const polylineCoords = [[baseLat, baseLng]];

        waypoints.forEach((wp) => {
            bounds.push([wp.lat, wp.lng]);
            polylineCoords.push([wp.lat, wp.lng]);

            const wpIcon = L.divIcon({
                className: 'wp-pin',
                html: `
                    <div style="background-color: #2563eb; color: white; border-radius: 9999px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2); border: 2px solid white; font-size: 11px; font-weight: 800;">
                        ${Number(wp.hari) || 1}
                    </div>
                `,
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
                .addTo(routeMapInstance)
                .bindPopup(wpPopup);
        });

        // Draw connecting route polyline
        if (polylineCoords.length > 1) {
            L.polyline(polylineCoords, {
                color: '#059669',
                weight: 4,
                opacity: 0.8,
                dashArray: '8, 8',
                lineJoin: 'round'
            }).addTo(routeMapInstance);
        }

        if (bounds.length > 1) {
            routeMapInstance.fitBounds(bounds, { padding: [40, 40] });
        }
    }

    // Auto-select tab if present in query param, URL hash, or validation error tab & wire edit modals
    @php
        $validationTab = $errors->hasAny(['judul', 'nominal', 'tanggal'])
            ? 'expenses'
            : ($errors->hasAny(['nama_barang', 'jumlah']) ? 'packing' : null);
    @endphp
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const validationTab = @json($validationTab);
        const tabParam = urlParams.get('tab') || validationTab || (window.location.hash ? window.location.hash.substring(1) : null);
        if (tabParam && ['itinerary', 'expenses', 'packing', 'map'].includes(tabParam)) {
            switchTab(tabParam);
        }

        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ['editItineraryModal', 'editExpenseModal', 'editPackingModal'].forEach(closeModal);
            }
        });

        document.querySelectorAll('[data-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetTab = btn.dataset.tab;
                if (targetTab) {
                    switchTab(targetTab);
                }
            });
        });

        const copyShareLinkBtn = document.getElementById('copyShareLinkBtn');
        if (copyShareLinkBtn) {
            copyShareLinkBtn.addEventListener('click', () => copyShareLink(copyShareLinkBtn));
        }

        ['editItineraryModal', 'editExpenseModal', 'editPackingModal'].forEach((modalId) => {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        closeModal(modalId);
                    }
                });
            }
        });

        document.querySelectorAll('.edit-itinerary-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('editItineraryForm');
                form.action = btn.dataset.action || '';
                const hariSelect = document.getElementById('editItnHari');
                const rangeNotice = document.getElementById('editItnRangeNotice');
                const requestedHari = btn.dataset.hari || '1';
                const hasOption = Array.from(hariSelect.options).some((opt) => opt.value === String(requestedHari));
                if (hasOption) {
                    hariSelect.value = String(requestedHari);
                    if (rangeNotice) rangeNotice.classList.add('hidden');
                } else {
                    hariSelect.value = hariSelect.options[hariSelect.options.length - 1]?.value || '1';
                    if (rangeNotice) rangeNotice.classList.remove('hidden');
                }
                document.getElementById('editItnWaktu').value = btn.dataset.waktu || '';
                document.getElementById('editItnKegiatan').value = btn.dataset.kegiatan || '';
                document.getElementById('editItnLokasi').value = btn.dataset.lokasi || '';
                document.getElementById('editItnBiaya').value = btn.dataset.biaya || '0';
                document.getElementById('editItnLat').value = btn.dataset.lat || '';
                document.getElementById('editItnLng').value = btn.dataset.lng || '';
                document.getElementById('editItnCatatan').value = btn.dataset.catatan || '';
                document.getElementById('editItnStatus').value = btn.dataset.status === 'completed' ? 'completed' : 'pending';
                openModal('editItineraryModal');
            });
        });

        document.querySelectorAll('.edit-expense-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('editExpenseForm');
                form.action = btn.dataset.action || '';
                document.getElementById('editExpJudul').value = btn.dataset.judul || '';
                document.getElementById('editExpNominal').value = btn.dataset.nominal || '0';
                const kat = (btn.dataset.kategori || 'lainnya') === 'tiket' ? 'tiket wisata' : (btn.dataset.kategori || 'lainnya');
                document.getElementById('editExpKategori').value = kat;
                document.getElementById('editExpTanggal').value = btn.dataset.tanggal || '';
                document.getElementById('editExpCatatan').value = btn.dataset.catatan || '';
                openModal('editExpenseModal');
            });
        });

        document.querySelectorAll('.edit-packing-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('editPackingForm');
                form.action = btn.dataset.action || '';
                document.getElementById('editPackNama').value = btn.dataset.nama || '';
                document.getElementById('editPackKategori').value = btn.dataset.kategori || 'Pakaian';
                document.getElementById('editPackJumlah').value = btn.dataset.jumlah || '1';
                openModal('editPackingModal');
            });
        });
    });

    // Copy shareable link to clipboard (Desktop & Mobile compatible)
    async function copyShareLink(btn) {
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
    }
</script>
@endpush
