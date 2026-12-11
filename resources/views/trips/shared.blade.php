@extends('layouts.app')

@section('title', $trip->nama_perjalanan . ' — Shared Itinerary | Triply')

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
<div class="max-w-5xl mx-auto px-6 md:px-12 py-10">
    <!-- Top Public Notice Bar -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 bg-emerald-50 border border-emerald-200 px-5 py-3.5 rounded-2xl">
        <div class="flex items-center gap-2.5 text-xs sm:text-sm text-emerald-900 font-semibold">
            <span class="px-2.5 py-1 rounded-full bg-emerald-700 text-white text-[11px] font-bold">🔗 Publik (Read-Only)</span>
            <span>Rencana perjalanan ini dibagikan secara publik melalui Triply.</span>
        </div>
        <a href="{{ route('trips.create', ['destinasi' => $trip->destinasi]) }}"
           class="text-xs font-bold text-emerald-800 hover:text-emerald-950 underline whitespace-nowrap">
            + Buat Rencana Serupa →
        </a>
    </div>

    <!-- Main Trip Summary Header (Public Safe Fields Only) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 md:p-10 mb-8">
        @php
            $badgeStyles = [
                'planned' => 'bg-orange-100 text-orange-800 border-orange-200',
                'ongoing' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'completed' => 'bg-slate-100 text-slate-700 border-slate-200',
            ];
            $badgeText = [
                'planned' => '⏳ Direncanakan',
                'ongoing' => '✈️ Sedang Berlangsung',
                'completed' => '✅ Telah Selesai',
            ];
        @endphp

        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-xs font-bold border {{ $badgeStyles[$trip->status] ?? 'bg-slate-100' }}">
                {{ $badgeText[$trip->status] ?? ucfirst($trip->status) }}
            </span>
            <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                📍 {{ $trip->destinasi }}
            </span>
        </div>

        <h1 class="text-2xl md:text-4xl font-extrabold text-slate-900 tracking-tight mb-6">
            {{ $trip->nama_perjalanan }}
        </h1>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-6 border-t border-slate-100 text-sm">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tanggal Mulai</p>
                <p class="font-bold text-slate-800 text-base mt-0.5">
                    {{ \Carbon\Carbon::parse($trip->tanggal_mulai)->format('d F Y') }}
                </p>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tanggal Selesai</p>
                <p class="font-bold text-slate-800 text-base mt-0.5">
                    {{ \Carbon\Carbon::parse($trip->tanggal_selesai)->format('d F Y') }}
                </p>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Durasi Liburan</p>
                <p class="font-bold text-emerald-700 text-base mt-0.5">
                    {{ $durationDays }} Hari Penuh
                </p>
            </div>
        </div>
    </div>

    <!-- Schedule by Day (Read-Only) -->
    <div class="space-y-6 mb-10">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <span>🗓️</span> Susunan Jadwal Perjalanan
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Rangkaian rencana aktivitas harian untuk destinasi {{ $trip->destinasi }}.</p>
            </div>
            <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">
                {{ $trip->itineraries->count() }} Kegiatan
            </span>
        </div>

        <div class="space-y-4">
            @for($day = 1; $day <= max($durationDays, 1); $day++)
                @php
                    $currentDate = \Carbon\Carbon::parse($trip->tanggal_mulai)->addDays($day - 1);
                    $dayItems = $itinerariesByDay->get($day, collect());
                @endphp
                <div class="bg-white p-5 md:p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                                H{{ $day }}
                            </span>
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm sm:text-base">Hari ke-{{ $day }}</h3>
                                <span class="text-[11px] text-slate-400">{{ $currentDate->format('l, d M Y') }}</span>
                            </div>
                        </div>
                        <span class="text-xs text-slate-500 font-medium">{{ $dayItems->count() }} Kegiatan</span>
                    </div>

                    @if($dayItems->isEmpty())
                        <p class="text-xs text-slate-400 italic py-2">Tidak ada agenda terjadwal pada hari ke-{{ $day }}.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach($dayItems as $item)
                                <div class="p-3.5 rounded-2xl border border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($item->waktu)
                                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">
                                                    ⏰ {{ $item->waktu }}
                                                </span>
                                            @endif
                                            <span class="font-bold text-sm text-slate-800">{{ $item->kegiatan }}</span>
                                        </div>
                                        @if($item->lokasi)
                                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                                                <span>📍</span> <span>{{ $item->lokasi }}</span>
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endfor

            @if(isset($outOfRangeItineraries) && $outOfRangeItineraries->isNotEmpty())
                @foreach($outOfRangeItineraries as $dayNum => $dayItems)
                    <div class="bg-white p-5 md:p-6 rounded-3xl border border-amber-200/80 shadow-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-amber-100 mb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center">
                                    H{{ $dayNum }}
                                </span>
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">Hari ke-{{ $dayNum }}</h3>
                                    <span class="text-[11px] text-amber-600">Agenda tambahan</span>
                                </div>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">{{ $dayItems->count() }} Kegiatan</span>
                        </div>
                        <div class="space-y-2.5">
                            @foreach($dayItems as $item)
                                <div class="p-3.5 rounded-2xl border border-slate-100 bg-slate-50/70">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($item->waktu)
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">⏰ {{ $item->waktu }}</span>
                                        @endif
                                        <span class="font-bold text-sm text-slate-800">{{ $item->kegiatan }}</span>
                                    </div>
                                    @if($item->lokasi)
                                        <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                                            <span>📍</span> <span>{{ $item->lokasi }}</span>
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <!-- Interactive Public Route Map -->
    <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs mb-10">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <span>🗺️</span> Peta Rute Destinasi
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Lokasi wisata dan rute kunjungan di {{ $trip->destinasi }}.</p>
            </div>
        </div>
        <div id="sharedRouteMap" class="w-full h-80 sm:h-96 rounded-2xl border border-slate-200 overflow-hidden relative z-0"></div>
    </div>

    <!-- Visitor CTA Footer -->
    <div class="bg-gradient-to-br from-emerald-900 to-slate-900 text-white p-8 rounded-3xl text-center shadow-lg">
        <h3 class="text-xl md:text-2xl font-extrabold mb-2">Rencanakan Perjalanan Impianmu dengan Triply</h3>
        <p class="text-emerald-100/80 text-xs sm:text-sm max-w-xl mx-auto mb-5">
            Susun jadwal liburan otomatis dengan AI, pantau pengeluaran aktual, kelola packing checklist, dan bagikan rencanamu ke teman seperjalanan.
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('ai.index') }}" class="px-5 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-extrabold text-xs sm:text-sm transition">
                ✨ Coba Asisten AI Gratis
            </a>
            <a href="{{ route('destinasi') }}" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm border border-white/20 transition">
                🏕️ Jelajahi Destinasi
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @php
            $baseLat = $destination ? $destination->display_latitude : -8.409518;
            $baseLng = $destination ? $destination->display_longitude : 115.188919;
            $waypoints = [];
            foreach ($trip->itineraries as $idx => $itn) {
                $latOffset = ($itn->latitude !== null) ? (float) $itn->latitude : $baseLat + (($idx % 4 + 1) * 0.02 * (($idx % 2 === 0) ? 1 : -1));
                $lngOffset = ($itn->longitude !== null) ? (float) $itn->longitude : $baseLng + (($idx % 3 + 1) * 0.02 * (($idx % 2 !== 0) ? 1 : -1));

                $waypoints[] = [
                    'hari' => $itn->hari_ke,
                    'waktu' => $itn->waktu ?: 'Hari ke-' . $itn->hari_ke,
                    'kegiatan' => $itn->kegiatan,
                    'lokasi' => $itn->lokasi ?: $trip->destinasi,
                    'lat' => (float) $latOffset,
                    'lng' => (float) $lngOffset,
                ];
            }
        @endphp

        const baseLat = {{ $baseLat }};
        const baseLng = {{ $baseLng }};
        const destinationName = @json($trip->destinasi);
        const waypoints = @json($waypoints);

        const map = L.map('sharedRouteMap', { scrollWheelZoom: false }).setView([baseLat, baseLng], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const bounds = [[baseLat, baseLng]];
        const polylineCoords = [[baseLat, baseLng]];

        const destIcon = L.divIcon({
            className: 'dest-pin',
            html: `<div style="background-color: #047857; color: white; border-radius: 9999px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3); border: 2px solid white; font-size: 16px;">📍</div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 36],
            popupAnchor: [0, -36]
        });

        const destPopup = document.createElement('div');
        destPopup.style.padding = '4px';
        const destStrong = document.createElement('strong');
        destStrong.style.color = '#047857';
        destStrong.textContent = destinationName;
        destPopup.appendChild(destStrong);

        L.marker([baseLat, baseLng], { icon: destIcon }).addTo(map)
            .bindPopup(destPopup);

        waypoints.forEach((wp) => {
            bounds.push([wp.lat, wp.lng]);
            polylineCoords.push([wp.lat, wp.lng]);

            const wpIcon = L.divIcon({
                className: 'wp-pin',
                html: `<div style="background-color: #2563eb; color: white; border-radius: 9999px; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2); border: 2px solid white; font-size: 11px; font-weight: 800;">${Number(wp.hari) || 1}</div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 28],
                popupAnchor: [0, -28]
            });

            const wpPopup = document.createElement('div');
            wpPopup.style.padding = '4px';

            const wpMeta = document.createElement('span');
            wpMeta.style.fontSize = '10px';
            wpMeta.style.fontWeight = '800';
            wpMeta.style.color = '#2563eb';
            wpMeta.textContent = `HARI ${wp.hari} • ${wp.waktu}`;

            const wpTitle = document.createElement('div');
            wpTitle.style.fontWeight = '700';
            wpTitle.style.fontSize = '12px';
            wpTitle.textContent = wp.kegiatan;

            const wpLoc = document.createElement('div');
            wpLoc.style.fontSize = '11px';
            wpLoc.style.color = '#64748b';
            wpLoc.textContent = '📍 ' + wp.lokasi;

            wpPopup.appendChild(wpMeta);
            wpPopup.appendChild(wpTitle);
            wpPopup.appendChild(wpLoc);

            L.marker([wp.lat, wp.lng], { icon: wpIcon }).addTo(map)
                .bindPopup(wpPopup);
        });

        if (polylineCoords.length > 1) {
            L.polyline(polylineCoords, { color: '#059669', weight: 4, opacity: 0.8, dashArray: '8, 8' }).addTo(map);
            map.fitBounds(bounds, { padding: [35, 35] });
        }
    });
</script>
@endpush
