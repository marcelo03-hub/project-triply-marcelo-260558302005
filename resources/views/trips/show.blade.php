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
<div class="max-w-6xl mx-auto px-6 md:px-12 py-10">
    <!-- Breadcrumb & Action Bar -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('trips.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:underline">
            <span>←</span> Kembali ke Perjalanan Saya
        </a>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Download PDF Button -->
            <a href="{{ route('trips.pdf', $trip) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs md:text-sm font-bold shadow-xs transition transform active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Download PDF</span>
            </a>

            <!-- Edit Button -->
            <a href="{{ route('trips.edit', $trip) }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs md:text-sm font-bold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                </svg>
                <span>Edit Rencana</span>
            </a>

            <!-- Delete Form -->
            <form action="{{ route('trips.destroy', $trip) }}" method="POST" 
                  data-confirm="Apakah kamu yakin ingin menghapus rencana liburan ini?">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 rounded-xl text-xs md:text-sm font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
            <p class="font-bold mb-1">Periksa kembali data yang dimasukkan:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Trip Card Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 md:p-10 mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div>
                @php
                    $badgeStyles = [
                        'planned' => 'bg-orange-100 text-orange-800 border-orange-200',
                        'ongoing' => 'bg-emerald-100 text-emerald-800 border-emerald-200 animate-pulse',
                        'completed' => 'bg-slate-100 text-slate-700 border-slate-200',
                    ];
                    $badgeText = [
                        'planned' => '⏳ Direncanakan',
                        'ongoing' => '✈️ Sedang Berlangsung',
                        'completed' => '✅ Telah Selesai',
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-xs font-bold border {{ $badgeStyles[$trip->status] ?? 'bg-slate-100' }}">
                        {{ $badgeText[$trip->status] ?? ucfirst($trip->status) }}
                    </span>
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                        📍 {{ $trip->destinasi }}
                    </span>
                    @if($trip->user)
                        <span class="text-xs text-slate-500 bg-slate-50 px-2.5 py-0.5 rounded-full">
                            👤 {{ $trip->user->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl md:text-4xl font-extrabold text-slate-900 tracking-tight">
                    {{ $trip->nama_perjalanan }}
                </h1>
            </div>

            <!-- Stats Overview Badges -->
            <div class="flex flex-wrap items-center gap-3 md:text-right">
                <div class="bg-emerald-50 border border-emerald-100 p-4 rounded-2xl">
                    <span class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider block">Target Anggaran</span>
                    <span class="text-xl md:text-2xl font-extrabold text-emerald-700 block">
                        Rp {{ number_format($trip->anggaran, 0, ',', '.') }}
                    </span>
                    <span class="text-[11px] text-emerald-600 block mt-0.5">
                        Biaya Terjadwal: Rp {{ number_format($totalItineraryCost, 0, ',', '.') }}
                    </span>
                </div>

                <div class="bg-slate-50 border border-slate-200 p-4 rounded-2xl">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Pengeluaran Aktual</span>
                    <span class="text-xl md:text-2xl font-extrabold text-slate-900 block">
                        Rp {{ number_format($totalActualExpense, 0, ',', '.') }}
                    </span>
                    @php
                        $diff = $trip->anggaran - $totalActualExpense;
                    @endphp
                    <span class="text-[11px] font-bold block mt-0.5 {{ $diff < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ $diff < 0 ? 'Melebihi Rp ' . number_format(abs($diff), 0, ',', '.') : 'Sisa Rp ' . number_format($diff, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Schedule Dates & Duration Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-6 text-sm">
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

        @if($trip->catatan)
            <div class="mt-6 pt-6 border-t border-slate-100 bg-slate-50 p-5 rounded-2xl">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">📝 Catatan & Preferensi:</p>
                <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-line">{{ $trip->catatan }}</p>
            </div>
        @endif

        <!-- Public Shareable Link Controls -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50 border border-slate-200/80 p-4 rounded-2xl">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-900">🔗 Bagikan Itinerary Publik (Read-Only)</span>
                        @if($trip->is_shared)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Aktif</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Nonaktif</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pengunjung dapat melihat jadwal & peta tanpa login. Data pribadi, catatan & keuangan tetap tersembunyi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('trips.share.toggle', $trip) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition shadow-2xs {{ $trip->is_shared ? 'bg-red-50 hover:bg-red-100 text-red-700 border border-red-200' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }}">
                            {{ $trip->is_shared ? 'Nonaktifkan Link' : '✨ Aktifkan Link Berbagi' }}
                        </button>
                    </form>

                    @if($trip->is_shared && $trip->share_url)
                        <form action="{{ route('trips.share.regenerate', $trip) }}" method="POST" class="inline"
                              data-confirm="Buat link berbagi baru? Link lama tidak akan dapat diakses lagi.">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition"
                                    title="Buat ulang token link">
                                🔄 Reset Link
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($trip->is_shared && $trip->share_url)
                <div class="mt-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-emerald-50/70 border border-emerald-200 p-3 rounded-2xl">
                    <input type="text" id="shareLinkInput" readonly value="{{ $trip->share_url }}"
                           class="flex-1 bg-white border border-emerald-200 rounded-xl px-3 py-2 text-xs font-mono text-slate-700 focus:outline-none">
                    <div class="flex items-center gap-2">
                        <button type="button" id="copyShareLinkBtn"
                                class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-bold transition whitespace-nowrap cursor-pointer">
                            📋 Salin Link
                        </button>
                        <a href="{{ $trip->share_url }}" target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2 bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 rounded-xl text-xs font-bold transition whitespace-nowrap">
                            👁️ Buka
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 mb-8 border-b border-slate-200 overflow-x-auto pb-1" role="tablist" aria-label="Bagian detail perjalanan">
        <button type="button" data-tab="itinerary" id="tabBtn-itinerary" role="tab" aria-selected="true" aria-controls="tabContent-itinerary"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap bg-emerald-700 text-white shadow-xs cursor-pointer">
            <span>🗓️</span>
            <span>Jadwal Itinerary</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-extrabold">{{ $trip->itineraries->count() }}</span>
        </button>

        <button type="button" data-tab="expenses" id="tabBtn-expenses" role="tab" aria-selected="false" aria-controls="tabContent-expenses"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200 cursor-pointer">
            <span>💰</span>
            <span>Expense Tracker</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-800 font-extrabold">{{ $expenses->count() }}</span>
        </button>

        <button type="button" data-tab="packing" id="tabBtn-packing" role="tab" aria-selected="false" aria-controls="tabContent-packing"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200 cursor-pointer">
            <span>🧳</span>
            <span>Packing Checklist</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] bg-blue-100 text-blue-800 font-extrabold">{{ $packingPercentage }}%</span>
        </button>

        <button type="button" data-tab="map" id="tabBtn-map" role="tab" aria-selected="false" aria-controls="tabContent-map"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200 cursor-pointer">
            <span>🗺️</span>
            <span>Peta Rute Perjalanan</span>
        </button>
    </div>

    <!-- TAB 1: ITINERARY -->
    <div id="tabContent-itinerary" class="tab-content">
        <div class="grid lg:grid-cols-12 gap-8">
            <!-- Itinerary List & Activity Manager (7 cols) -->
            <div class="lg:col-span-7 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <span>🗓️</span> Susunan Itinerary Kegiatan
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Susun jadwal berdasarkan hari, waktu, lokasi & estimasi biaya</p>
                    </div>
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">
                        {{ $trip->itineraries->count() }} Kegiatan
                    </span>
                </div>

                <!-- Form Tambah Kegiatan Cepat -->
                <div class="bg-white p-5 rounded-3xl border border-emerald-100 shadow-xs">
                    <h3 class="font-bold text-sm text-slate-900 mb-3 flex items-center gap-1.5">
                        <span class="text-emerald-700 font-extrabold">+</span> Tambah Kegiatan ke Itinerary
                    </h3>
                    <form action="{{ route('trips.itineraries.store', $trip) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <div>
                                <label for="addItnHari" class="block text-[11px] font-bold text-slate-500 mb-1">Hari Ke</label>
                                <select id="addItnHari" name="hari_ke" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                    @for($d = 1; $d <= max($durationDays, 1); $d++)
                                        <option value="{{ $d }}">Hari ke-{{ $d }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="addItnWaktu" class="block text-[11px] font-bold text-slate-500 mb-1">Waktu</label>
                                <input id="addItnWaktu" type="text" name="waktu" placeholder="09:00 / Pagi"
                                       class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="addItnBiaya" class="block text-[11px] font-bold text-slate-500 mb-1">Estimasi Biaya (Rp)</label>
                                <input id="addItnBiaya" type="number" name="estimasi_biaya" placeholder="50000" min="0" step="1"
                                       class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label for="addItnKegiatan" class="block text-[11px] font-bold text-slate-500 mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                                <input id="addItnKegiatan" type="text" name="kegiatan" required placeholder="Contoh: Snorkeling di Gili Trawangan"
                                       class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="addItnLokasi" class="block text-[11px] font-bold text-slate-500 mb-1">Lokasi Tempat</label>
                                <input id="addItnLokasi" type="text" name="lokasi" placeholder="Contoh: Dermaga Utama Gili"
                                       class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <details class="rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs">
                            <summary class="cursor-pointer font-semibold text-slate-600 select-none">
                                📍 Koordinat Peta Spesifik (Opsional)
                            </summary>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2.5">
                                <div>
                                    <label for="addItnLat" class="block text-[11px] font-bold text-slate-500 mb-1">Latitude (-90 s/d 90)</label>
                                    <input id="addItnLat" type="number" step="any" name="latitude" placeholder="Contoh: -8.8291"
                                           class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                </div>
                                <div>
                                    <label for="addItnLng" class="block text-[11px] font-bold text-slate-500 mb-1">Longitude (-180 s/d 180)</label>
                                    <input id="addItnLng" type="number" step="any" name="longitude" placeholder="Contoh: 115.0849"
                                           class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                </div>
                            </div>
                        </details>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 pt-1">
                            <input type="text" name="catatan" placeholder="Catatan kecil / tips tambahan (opsional)..."
                                   class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" 
                                    class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-4 py-2 rounded-xl text-xs transition shadow-xs shrink-0">
                                + Simpan Jadwal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Grouped Itineraries by Day -->
                <div class="space-y-4">
                    @for($day = 1; $day <= max($durationDays, 1); $day++)
                        @php
                            $currentDate = \Carbon\Carbon::parse($trip->tanggal_mulai)->addDays($day - 1);
                            $dayItems = $itinerariesByDay->get($day, collect());
                        @endphp
                        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                                        H{{ $day }}
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-slate-900 text-sm">
                                            Hari ke-{{ $day }}
                                        </h3>
                                        <span class="text-[11px] text-slate-400">
                                            {{ $currentDate->format('l, d M Y') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-500 font-medium">
                                    {{ $dayItems->count() }} Kegiatan
                                </span>
                            </div>

                            @if($dayItems->isEmpty())
                                <p class="text-xs text-slate-400 italic py-2">
                                    Belum ada agenda kegiatan untuk hari ke-{{ $day }}. Tambahkan kegiatan di form atas.
                                </p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach($dayItems as $item)
                                        <div class="p-3 rounded-2xl border {{ $item->status === 'completed' ? 'bg-slate-50/70 border-slate-200 text-slate-400' : 'bg-white border-slate-100 shadow-2xs' }} flex items-start justify-between gap-3 transition">
                                            <div class="flex items-start gap-2.5 flex-1 min-w-0">
                                                <!-- Toggle Status -->
                                                <form action="{{ route('trips.itineraries.toggle', [$trip, $item]) }}" method="POST" class="pt-0.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            aria-label="{{ $item->status === 'completed' ? 'Tandai belum selesai: ' . $item->kegiatan : 'Tandai selesai: ' . $item->kegiatan }}"
                                                            class="w-5 h-5 rounded-md border flex items-center justify-center transition {{ $item->status === 'completed' ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 hover:border-emerald-500 bg-white' }}"
                                                            title="Tandai selesai">
                                                        @if($item->status === 'completed')
                                                            ✓
                                                        @endif
                                                    </button>
                                                </form>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if($item->waktu)
                                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                                                ⏰ {{ $item->waktu }}
                                                            </span>
                                                        @endif
                                                        <span class="font-bold text-sm {{ $item->status === 'completed' ? 'line-through text-slate-400' : 'text-slate-800' }}">
                                                            {{ $item->kegiatan }}
                                                        </span>
                                                    </div>

                                                    @if($item->lokasi)
                                                        <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                                                            <span>📍</span> <span>{{ $item->lokasi }}</span>
                                                        </p>
                                                    @endif

                                                    @if($item->catatan)
                                                        <p class="text-xs text-slate-400 italic mt-0.5">
                                                            💬 {{ $item->catatan }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($item->estimasi_biaya > 0)
                                                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                                                        Rp {{ number_format($item->estimasi_biaya, 0, ',', '.') }}
                                                    </span>
                                                @endif

                                                <button type="button"
                                                        class="edit-itinerary-btn text-slate-400 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                        aria-label="Edit kegiatan {{ $item->kegiatan }}"
                                                        title="Edit kegiatan"
                                                        data-action="{{ route('trips.itineraries.update', [$trip, $item]) }}"
                                                        data-hari="{{ $item->hari_ke }}"
                                                        data-waktu="{{ $item->waktu }}"
                                                        data-kegiatan="{{ $item->kegiatan }}"
                                                        data-lokasi="{{ $item->lokasi }}"
                                                        data-biaya="{{ (float) $item->estimasi_biaya }}"
                                                        data-catatan="{{ $item->catatan }}"
                                                        data-lat="{{ $item->latitude }}"
                                                        data-lng="{{ $item->longitude }}"
                                                        data-status="{{ $item->status }}">
                                                    ✏️
                                                </button>

                                                <form action="{{ route('trips.itineraries.destroy', [$trip, $item]) }}" method="POST"
                                                      data-confirm="Hapus kegiatan ini dari jadwal?" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus kegiatan {{ $item->kegiatan }}" class="text-slate-400 hover:text-red-600 text-xs p-1.5 rounded-lg hover:bg-red-50 transition" title="Hapus">
                                                        ✕
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endfor

                    @if(isset($outOfRangeItineraries) && $outOfRangeItineraries->isNotEmpty())
                        <div class="bg-amber-50 p-5 rounded-3xl border border-amber-200 shadow-xs space-y-4">
                            <div>
                                <h3 class="font-bold text-amber-900 text-sm flex items-center gap-1.5">
                                    <span>⚠️</span> Jadwal di Luar Durasi Trip ({{ $durationDays }} Hari)
                                </h3>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Kegiatan berikut memiliki nomor hari melebihi tanggal akhir perjalanan. Silakan edit untuk memindahkannya ke hari yang sesuai atau hapus jika tidak diperlukan.
                                </p>
                            </div>
                            @foreach($outOfRangeItineraries as $dayNum => $dayItems)
                                <div class="bg-white p-4 rounded-2xl border border-amber-100 space-y-2.5">
                                    <p class="text-xs font-extrabold text-amber-800">Hari ke-{{ $dayNum }} ({{ $dayItems->count() }} Kegiatan)</p>
                                    @foreach($dayItems as $item)
                                        <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 flex items-start justify-between gap-3">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if($item->waktu)
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700">⏰ {{ $item->waktu }}</span>
                                                    @endif
                                                    <span class="font-bold text-xs text-slate-800">{{ $item->kegiatan }}</span>
                                                </div>
                                                @if($item->lokasi)
                                                    <p class="text-[11px] text-slate-500 mt-1">📍 {{ $item->lokasi }}</p>
                                                @endif
                                                @if($item->catatan)
                                                    <p class="text-[11px] text-slate-400 italic mt-0.5">💬 {{ $item->catatan }}</p>
                                                @endif
                                                @if($item->estimasi_biaya > 0)
                                                    <span class="inline-block mt-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                                        Rp {{ number_format($item->estimasi_biaya, 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button"
                                                        class="edit-itinerary-btn text-slate-500 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                        aria-label="Edit kegiatan {{ $item->kegiatan }}"
                                                        data-action="{{ route('trips.itineraries.update', [$trip, $item]) }}"
                                                        data-hari="{{ $item->hari_ke }}"
                                                        data-waktu="{{ $item->waktu }}"
                                                        data-kegiatan="{{ $item->kegiatan }}"
                                                        data-lokasi="{{ $item->lokasi }}"
                                                        data-biaya="{{ (float) $item->estimasi_biaya }}"
                                                        data-catatan="{{ $item->catatan }}"
                                                        data-lat="{{ $item->latitude }}"
                                                        data-lng="{{ $item->longitude }}"
                                                        data-status="{{ $item->status }}">
                                                    ✏️
                                                </button>
                                                <form action="{{ route('trips.itineraries.destroy', [$trip, $item]) }}" method="POST"
                                                      data-confirm="Hapus kegiatan ini dari jadwal?" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus kegiatan {{ $item->kegiatan }}" class="text-slate-400 hover:text-red-600 text-xs p-1.5">✕</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Cost Estimation & Allocation (5 cols) -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Cost Comparison Box -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                            <span>💰</span> Estimasi & Realisasi Biaya
                        </h3>
                        <a href="{{ route('anggaran') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Kalkulator ↗
                        </a>
                    </div>

                    <div class="space-y-3">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Target Anggaran Trip</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format($trip->anggaran, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Estimasi Kegiatan Terjadwal</span>
                            <span class="font-bold text-sky-700">Rp {{ number_format($totalItineraryCost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Pengeluaran Aktual Tercatat</span>
                            <span class="font-bold text-orange-600">Rp {{ number_format($totalActualExpense, 0, ',', '.') }}</span>
                        </div>

                        @php
                            $sisaAktual = (float) $trip->anggaran - $totalActualExpense;
                            $percentUsed = $trip->anggaran > 0 ? min(100, round(($totalActualExpense / $trip->anggaran) * 100)) : 0;
                        @endphp

                        <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden mt-1">
                            <div class="h-2.5 rounded-full {{ $sisaAktual < 0 ? 'bg-red-500' : 'bg-emerald-600' }}" style="width: {{ $percentUsed }}%"></div>
                        </div>

                        <div class="flex justify-between items-center text-xs pt-1">
                            <span class="font-bold {{ $sisaAktual < 0 ? 'text-red-600' : 'text-slate-700' }}">
                                {{ $sisaAktual < 0 ? 'Overbudget Aktual:' : 'Sisa Anggaran Aktual:' }}
                            </span>
                            <span class="font-extrabold text-sm {{ $sisaAktual < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                Rp {{ number_format(abs($sisaAktual), 0, ',', '.') }}
                            </span>
                        </div>

                        <button type="button" data-tab="expenses"
                                class="w-full mt-2 py-2 px-3 rounded-xl bg-slate-50 hover:bg-emerald-50 text-emerald-700 border border-slate-200 hover:border-emerald-200 text-xs font-bold transition cursor-pointer">
                            Kelola Pengeluaran Aktual ({{ $expenses->count() }}) →
                        </button>
                    </div>
                </div>

                <!-- Smart Budget Breakdown -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                        <span>📊</span> Rekomendasi Alokasi Dana
                    </h3>

                    <div class="space-y-3">
                        @foreach($budgetBreakdown as $key => $item)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                        <span>{{ $item['icon'] }}</span>
                                        <span>{{ $item['name'] }}</span>
                                    </span>
                                    <span class="font-extrabold text-slate-900">
                                        Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                        <span class="text-slate-400 font-normal">({{ $item['percentage'] }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $item['percentage'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-slate-100 text-xs text-slate-400 leading-relaxed">
                        💡 Rekomendasi pembagian alokasi dana disusun berdasarkan rata-rata biaya standar akomodasi, konsumsi, tiket & transportasi.
                    </div>
                </div>

                <!-- AI Travel Assistant Widget Box -->
                <div class="bg-linear-to-br from-emerald-600 to-teal-800 text-white p-6 rounded-3xl shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-2xl">✨</span>
                        <h3 class="font-extrabold text-base">Asisten AI Triply</h3>
                    </div>
                    <p class="text-xs text-emerald-100 leading-relaxed mb-4">
                        Butuh ide tambahan itinerary atau rekomendasi tempat hidden-gem di {{ $trip->destinasi }}?
                    </p>
                    <a href="{{ route('ai.index', ['trip_id' => $trip->id]) }}" 
                       class="inline-flex items-center justify-center gap-2 w-full bg-white text-emerald-800 font-bold py-2.5 px-4 rounded-xl text-xs hover:bg-emerald-50 shadow-xs transition">
                        <span>Konsultasi Itinerary dengan AI →</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: EXPENSE TRACKER -->
    <div id="tabContent-expenses" class="tab-content hidden space-y-8">
        <!-- Budget vs Actual Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Target Anggaran</span>
                <span class="text-2xl font-extrabold text-slate-800 block mt-1">
                    Rp {{ number_format($trip->anggaran, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Batas pagu yang direncanakan</span>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Pengeluaran Aktual</span>
                <span class="text-2xl font-extrabold text-emerald-700 block mt-1">
                    Rp {{ number_format($totalActualExpense, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">{{ $expenses->count() }} transaksi tercatat</span>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Status Saldo Anggaran</span>
                @php
                    $expenseDiff = $trip->anggaran - $totalActualExpense;
                    $expenseRatio = $trip->anggaran > 0 ? round(($totalActualExpense / $trip->anggaran) * 100) : 0;
                @endphp
                <span class="text-2xl font-extrabold block mt-1 {{ $expenseDiff < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                    Rp {{ number_format(abs($expenseDiff), 0, ',', '.') }}
                </span>
                <span class="text-xs font-semibold block mt-1 {{ $expenseDiff < 0 ? 'text-red-500' : 'text-slate-500' }}">
                    {{ $expenseDiff < 0 ? '⚠️ Overbudget (' . $expenseRatio . '%)' : '✅ Sisa dana aman (' . $expenseRatio . '% terpakai)' }}
                </span>
            </div>
        </div>

        <!-- Expense Category Breakdown Progress -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>📊</span> Rincian Pengeluaran Berdasarkan Kategori
            </h3>

            @php
                $catIcons = [
                    'transportasi' => '🚗',
                    'akomodasi' => '🏨',
                    'makanan' => '🍜',
                    'tiket wisata' => '🎟️',
                    'tiket' => '🎟️',
                    'belanja' => '🛍️',
                    'lainnya' => '📦',
                ];
                $allCats = [
                    'transportasi' => 'Transportasi',
                    'akomodasi' => 'Akomodasi',
                    'makanan' => 'Makanan',
                    'tiket wisata' => 'Tiket Wisata',
                    'belanja' => 'Belanja',
                    'lainnya' => 'Lainnya',
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($allCats as $key => $catName)
                    @php
                        $catTotal = $expensesByCategory->get($key, 0);
                        if ($key === 'tiket wisata') {
                            $catTotal += $expensesByCategory->get('tiket', 0);
                        }
                        $catPct = $totalActualExpense > 0 ? round(($catTotal / $totalActualExpense) * 100) : 0;
                    @endphp
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                <span>{{ $catIcons[$key] ?? '🏷️' }}</span>
                                <span>{{ $catName }}</span>
                            </span>
                            <span class="font-extrabold text-slate-900">
                                Rp {{ number_format($catTotal, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                            <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $catPct }}%"></div>
                        </div>
                        <span class="text-[11px] text-slate-400 mt-1 block text-right">{{ $catPct }}% dari total belanja</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Add Expense Form -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-emerald-100 shadow-xs">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>➕</span> Catat Pengeluaran Baru
            </h3>
            <form action="{{ route('trips.expenses.store', $trip) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="addExpJudul" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nama / Judul Pengeluaran <span class="text-red-500">*</span>
                        </label>
                        <input id="addExpJudul" type="text" name="judul" required placeholder="Contoh: Tiket Pesawat Pulang-Pergi"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="addExpNominal" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nominal (Rp) <span class="text-red-500">*</span>
                        </label>
                        <input id="addExpNominal" type="number" name="nominal" required min="0" step="1" placeholder="Contoh: 750000"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="addExpKategori" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <select id="addExpKategori" name="kategori" required class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                            <option value="transportasi">🚗 Transportasi</option>
                            <option value="akomodasi">🏨 Akomodasi</option>
                            <option value="makanan">🍜 Makanan</option>
                            <option value="tiket wisata">🎟️ Tiket Wisata</option>
                            <option value="belanja">🛍️ Belanja</option>
                            <option value="lainnya">📦 Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tanggal Pengeluaran <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="tanggal" required value="{{ date('Y-m-d') }}"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Catatan Tambahan (Opsional)
                        </label>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text" name="catatan" placeholder="Keterangan transaksi, nota, atau tempat pembelian..."
                                   class="flex-1 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" 
                                    class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-6 py-2.5 rounded-2xl text-xs transition shadow-xs whitespace-nowrap">
                                + Simpan Pengeluaran
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Expense History Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span>🧾</span> Riwayat Pengeluaran
                </h3>
                <span class="text-xs font-bold text-slate-500">{{ $expenses->count() }} Data</span>
            </div>

            @if($expenses->isEmpty())
                <div class="p-12 text-center">
                    <p class="text-4xl mb-3">💸</p>
                    <h4 class="text-base font-bold text-slate-800">Belum Ada Pengeluaran yang Dicatat</h4>
                    <p class="text-slate-400 text-xs mt-1">Gunakan form di atas untuk mencatat pengeluaran harian selama perjalanan.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-400 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="p-4 pl-6">Tanggal</th>
                                <th class="p-4">Pengeluaran</th>
                                <th class="p-4">Kategori</th>
                                <th class="p-4">Catatan</th>
                                <th class="p-4 text-right">Nominal</th>
                                <th class="p-4 pr-6 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach($expenses as $exp)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="p-4 pl-6 text-slate-500 whitespace-nowrap">
                                        {{ $exp->tanggal ? \Carbon\Carbon::parse($exp->tanggal)->format('d M Y') : '-' }}
                                    </td>
                                    <td class="p-4 font-bold text-slate-900">
                                        {{ $exp->judul }}
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            <span>{{ $catIcons[$exp->kategori] ?? '🏷️' }}</span>
                                            <span>{{ $exp->kategori }}</span>
                                        </span>
                                    </td>
                                    <td class="p-4 text-slate-500 max-w-xs truncate">
                                        {{ $exp->catatan ?: '-' }}
                                    </td>
                                    <td class="p-4 text-right font-extrabold text-emerald-700 whitespace-nowrap">
                                        Rp {{ number_format($exp->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="p-4 pr-6 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="edit-expense-btn text-slate-400 hover:text-emerald-700 p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                    aria-label="Edit pengeluaran {{ $exp->judul }}"
                                                    title="Edit pengeluaran"
                                                    data-action="{{ route('trips.expenses.update', [$trip, $exp]) }}"
                                                    data-judul="{{ $exp->judul }}"
                                                    data-nominal="{{ (float) $exp->nominal }}"
                                                    data-kategori="{{ strtolower($exp->kategori) }}"
                                                    data-tanggal="{{ $exp->tanggal ? \Carbon\Carbon::parse($exp->tanggal)->format('Y-m-d') : '' }}"
                                                    data-catatan="{{ $exp->catatan }}">
                                                ✏️
                                            </button>
                                            <form action="{{ route('trips.expenses.destroy', [$trip, $exp]) }}" method="POST"
                                                  data-confirm="Hapus catatan pengeluaran ini?" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus pengeluaran {{ $exp->judul }}" class="text-slate-400 hover:text-red-600 p-1.5 rounded-lg hover:bg-red-50 transition" title="Hapus">
                                                    ✕
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200">
                            <tr>
                                <td colspan="4" class="p-4 pl-6 text-right uppercase tracking-wider">Total Pengeluaran Aktual:</td>
                                <td class="p-4 text-right text-emerald-800 text-sm">
                                    Rp {{ number_format($totalActualExpense, 0, ',', '.') }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 3: PACKING CHECKLIST -->
    <div id="tabContent-packing" class="tab-content hidden space-y-8">
        <!-- Progress Bar Card -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-3">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                        <span>🧳</span> Persiapan Barang Bawaan (Packing)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pantau perlengkapan yang sudah masuk ke koper dan tas perjalananmu.</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl font-extrabold text-emerald-700">{{ $packedCount }}/{{ $totalPacking }}</span>
                    <span class="text-xs text-slate-400 font-semibold block">Barang Disiapkan ({{ $packingPercentage }}%)</span>
                </div>
            </div>

            <div class="w-full bg-slate-100 rounded-full h-3.5 overflow-hidden">
                <div class="bg-emerald-600 h-3.5 rounded-full transition-all duration-500" style="width: {{ $packingPercentage }}%"></div>
            </div>
        </div>

        <!-- Add Packing Item Form -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-blue-100 shadow-xs">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>➕</span> Tambah Barang ke Checklist
            </h3>
            <form action="{{ route('trips.packing.store', $trip) }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nama Barang <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_barang" required placeholder="Contoh: Paspor / KTP, Sunblock, Charger HP..."
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="packingKategoriInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="packingKategoriInput" name="kategori" list="packingCategoryList" required
                               value="Pakaian" placeholder="Pilih atau ketik kategori..."
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <datalist id="packingCategoryList">
                            @foreach($allPackingCats as $pCat)
                                <option value="{{ $pCat }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Jumlah
                        </label>
                        <div class="flex gap-2">
                            <input type="number" name="jumlah" value="1" min="1" max="99"
                                   class="w-20 border border-slate-200 rounded-2xl px-3 py-2.5 text-xs text-center font-bold focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" 
                                    class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2.5 px-3 rounded-2xl text-xs transition shadow-xs">
                                + Simpan
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Packing Items Grouped by Category -->
        <div class="space-y-6">
            @php
                $packingCats = ['Dokumen & Uang', 'Pakaian', 'Gadget & Elektronik', 'Obat & Toiletries', 'Aksesoris & Lainnya'];
                $catBadgeIcons = [
                    'Dokumen & Uang' => '📄',
                    'Pakaian' => '👕',
                    'Gadget & Elektronik' => '🔌',
                    'Obat & Toiletries' => '💊',
                    'Aksesoris & Lainnya' => '🎒',
                ];
            @endphp

            @if($packingItems->isEmpty())
                <div class="bg-white p-12 text-center rounded-3xl border border-dashed border-slate-200">
                    <p class="text-4xl mb-3">🧳</p>
                    <h4 class="text-base font-bold text-slate-800">Daftar Bawaan Masih Kosong</h4>
                    <p class="text-slate-400 text-xs mt-1">Tambahkan barang-barang penting menggunakan form di atas agar tidak ada yang tertinggal.</p>
                </div>
            @else
                <div class="grid md:grid-cols-2 gap-6">
                    @foreach($allPackingCats as $cat)
                        @php
                            $itemsInCat = $packingByCategory->get($cat, collect());
                        @endphp
                        @if($itemsInCat->isNotEmpty())
                            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                                    <h4 class="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                                        <span>{{ $catBadgeIcons[$cat] ?? '🏷️' }}</span>
                                        <span>{{ $cat }}</span>
                                    </h4>
                                    <span class="text-xs text-slate-400 font-semibold">
                                        {{ $itemsInCat->where('is_packed', true)->count() }}/{{ $itemsInCat->count() }} Siap
                                    </span>
                                </div>

                                <div class="space-y-2.5">
                                    @foreach($itemsInCat as $item)
                                        <div class="p-3 rounded-2xl border {{ $item->is_packed ? 'bg-emerald-50/40 border-emerald-100 text-slate-400' : 'bg-slate-50 border-slate-100' }} flex items-center justify-between gap-3 transition">
                                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                                <form action="{{ route('trips.packing.toggle', [$trip, $item]) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            aria-label="{{ $item->is_packed ? 'Tandai belum siap: ' . $item->nama_barang : 'Tandai siap: ' . $item->nama_barang }}"
                                                            class="w-5 h-5 rounded-md border flex items-center justify-center transition {{ $item->is_packed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 hover:border-emerald-500 bg-white' }}">
                                                        @if($item->is_packed) ✓ @endif
                                                    </button>
                                                </form>

                                                <span class="text-xs font-bold {{ $item->is_packed ? 'line-through text-slate-400' : 'text-slate-800' }} truncate">
                                                    {{ $item->nama_barang }}
                                                </span>

                                                @if($item->jumlah > 1)
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-200 text-slate-600 text-[10px] font-extrabold">
                                                        x{{ $item->jumlah }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button"
                                                        class="edit-packing-btn text-slate-400 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                        aria-label="Edit barang {{ $item->nama_barang }}"
                                                        title="Edit barang"
                                                        data-action="{{ route('trips.packing.update', [$trip, $item]) }}"
                                                        data-nama="{{ $item->nama_barang }}"
                                                        data-kategori="{{ $item->kategori }}"
                                                        data-jumlah="{{ $item->jumlah }}">
                                                    ✏️
                                                </button>
                                                <form action="{{ route('trips.packing.destroy', [$trip, $item]) }}" method="POST"
                                                      data-confirm="Hapus barang ini dari daftar?" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus barang {{ $item->nama_barang }}" class="text-slate-400 hover:text-red-600 text-xs p-1.5 rounded-lg hover:bg-red-50 transition" title="Hapus">
                                                        ✕
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 4: INTERACTIVE ROUTE MAP -->
    <div id="tabContent-map" class="tab-content hidden space-y-6">
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                        <span>🗺️</span> Peta Rute & Titik Kunjungan Liburan
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Visualisasi rute kegiatan harian dan titik kunjungan di {{ $trip->destinasi }}.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        📍 {{ $trip->itineraries->count() }} Titik Terjadwal
                    </span>
                </div>
            </div>

            <!-- Route Map Canvas -->
            <div id="routeMap" class="w-full h-[450px] sm:h-[520px] rounded-2xl border border-slate-200 overflow-hidden relative z-0"></div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500 pt-3 border-t border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-700 inline-block"></span>
                    <span>Destinasi Utama</span>
                    <span class="w-3 h-3 rounded-full bg-blue-600 inline-block ml-2"></span>
                    <span>Jadwal Kegiatan (Waypoints)</span>
                </div>
        <span class="text-slate-400">Peta ditenagai oleh Leaflet & OpenStreetMap</span>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 1: EDIT ITINERARY -->
<div id="editItineraryModal" role="dialog" aria-modal="true" aria-labelledby="editItineraryTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h3 id="editItineraryTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Kegiatan Itinerary</h3>
            <button type="button" data-close-modal="editItineraryModal" aria-label="Tutup modal edit itinerary"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editItineraryForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div id="editItnRangeNotice" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                Hari sebelumnya melebihi durasi trip ({{ $durationDays }} hari). Silakan pilih hari yang sesuai di bawah ini.
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="editItnHari" class="block text-xs font-bold text-slate-600 mb-1">Hari Ke</label>
                    <select id="editItnHari" name="hari_ke" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @for($d = 1; $d <= max($durationDays, 1); $d++)
                            <option value="{{ $d }}">Hari ke-{{ $d }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="editItnWaktu" class="block text-xs font-bold text-slate-600 mb-1">Waktu</label>
                    <input type="text" id="editItnWaktu" name="waktu" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnStatus" class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                    <select id="editItnStatus" name="status" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="pending">Pending</option>
                        <option value="completed">Selesai</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="editItnKegiatan" class="block text-xs font-bold text-slate-600 mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                <input type="text" id="editItnKegiatan" name="kegiatan" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editItnLokasi" class="block text-xs font-bold text-slate-600 mb-1">Lokasi</label>
                    <input type="text" id="editItnLokasi" name="lokasi" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnBiaya" class="block text-xs font-bold text-slate-600 mb-1">Estimasi Biaya (Rp)</label>
                    <input type="number" id="editItnBiaya" name="estimasi_biaya" min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editItnLat" class="block text-xs font-bold text-slate-600 mb-1">Latitude (Opsional)</label>
                    <input type="number" step="any" id="editItnLat" name="latitude" placeholder="-8.8291" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnLng" class="block text-xs font-bold text-slate-600 mb-1">Longitude (Opsional)</label>
                    <input type="number" step="any" id="editItnLng" name="longitude" placeholder="115.0849" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
            </div>
            <div>
                <label for="editItnCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                <textarea id="editItnCatatan" name="catatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editItineraryModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: EDIT EXPENSE -->
<div id="editExpenseModal" role="dialog" aria-modal="true" aria-labelledby="editExpenseTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h3 id="editExpenseTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Pengeluaran</h3>
            <button type="button" data-close-modal="editExpenseModal" aria-label="Tutup modal edit pengeluaran"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editExpenseForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="editExpJudul" class="block text-xs font-bold text-slate-600 mb-1">Judul Pengeluaran <span class="text-red-500">*</span></label>
                <input type="text" id="editExpJudul" name="judul" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editExpNominal" class="block text-xs font-bold text-slate-600 mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" id="editExpNominal" name="nominal" required min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editExpKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                    <select id="editExpKategori" name="kategori" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="transportasi">🚗 Transportasi</option>
                        <option value="akomodasi">🏨 Akomodasi</option>
                        <option value="makanan">🍜 Makanan</option>
                        <option value="tiket wisata">🎟️ Tiket Wisata</option>
                        <option value="belanja">🛍️ Belanja</option>
                        <option value="lainnya">📦 Lainnya</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="editExpTanggal" class="block text-xs font-bold text-slate-600 mb-1">Tanggal</label>
                <input type="date" id="editExpTanggal" name="tanggal" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editExpCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                <textarea id="editExpCatatan" name="catatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editExpenseModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: EDIT PACKING ITEM -->
<div id="editPackingModal" role="dialog" aria-modal="true" aria-labelledby="editPackingTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h3 id="editPackingTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Barang Bawaan</h3>
            <button type="button" data-close-modal="editPackingModal" aria-label="Tutup modal edit barang"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editPackingForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="editPackNama" class="block text-xs font-bold text-slate-600 mb-1">Nama Barang <span class="text-red-500">*</span></label>
                <input type="text" id="editPackNama" name="nama_barang" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editPackKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                <input type="text" id="editPackKategori" name="kategori" list="packingCategoryList" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editPackJumlah" class="block text-xs font-bold text-slate-600 mb-1">Jumlah <span class="text-red-500">*</span></label>
                <input type="number" id="editPackJumlah" name="jumlah" required min="1" max="99" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editPackingModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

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
