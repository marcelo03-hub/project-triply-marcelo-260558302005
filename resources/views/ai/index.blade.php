@extends('layouts.app')

@section('title', 'AI Travel Assistant — Susun Itinerary Otomatis | Triply')

@section('content')
<div class="max-w-5xl mx-auto px-6 md:px-12 py-10">
    <!-- Header -->
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-linear-to-r from-emerald-100 to-teal-100 text-emerald-800 border border-emerald-200 shadow-2xs mb-3">
            <span>✨</span> Triply Smart AI Engine
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight">
            Asisten Perjalanan AI
        </h1>
        <p class="text-slate-600 text-sm md:text-base mt-2">
            Ketik destinasi impian, tanggal, jumlah orang, dan preferensi gaya liburanmu. AI akan menyusunkan jadwal itinerary harian, rekomendasi spot terbaik, serta rincian estimasi biaya secara instan.
        </p>
    </div>

    @if (!empty($restoredDraft))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="text-lg">✅</span>
                <span class="font-semibold">Draft rencana perjalanan AI Anda sebelum login telah dipulihkan. Silakan tinjau lalu klik <strong>Simpan ke Perjalanan Saya</strong>.</span>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Error Banner (Hidden by default) -->
    <div id="aiErrorBanner" class="hidden mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="text-base">⚠️</span>
            <span id="aiErrorMessage">Gagal menyusun itinerary. Periksa kembali data inputanmu.</span>
        </div>
        <button type="button" id="closeAiErrorBtn" aria-label="Tutup pesan error" class="text-red-500 hover:text-red-700">✕</button>
    </div>

    <!-- AI Generator Input Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-md p-6 md:p-10 mb-10">
        <form id="aiTripForm" class="space-y-6">
            @csrf
            <div class="grid md:grid-cols-3 gap-6">
                <!-- Destinasi -->
                <div class="md:col-span-1">
                    <label for="aiDestinasi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Destinasi Impian <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="aiDestinasi" name="destinasi" required
                           value="{{ $restoredDraft['destinasi'] ?? ($selectedTrip ? $selectedTrip->destinasi : request('destinasi', 'Bali')) }}"
                           placeholder="Contoh: Bali, Lombok, Yogyakarta, Tokyo..."
                           class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label for="aiTanggalMulai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Mulai
                    </label>
                    <input type="date" id="aiTanggalMulai" name="tanggal_mulai"
                           value="{{ $restoredDraft['tanggal_mulai'] ?? date('Y-m-d', strtotime('+7 days')) }}"
                           class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                </div>

                <!-- Durasi Hari -->
                <div>
                    <label for="aiDurasi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Durasi Liburan <span class="text-red-500">*</span>
                    </label>
                    <select id="aiDurasi" name="durasi_hari" class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        @php $defaultDurasi = (int) ($restoredDraft['durasi_hari'] ?? 3); @endphp
                        <option value="1" {{ $defaultDurasi === 1 ? 'selected' : '' }}>1 Hari (Day Trip)</option>
                        <option value="2" {{ $defaultDurasi === 2 ? 'selected' : '' }}>2 Hari (Weekend Getaway)</option>
                        <option value="3" {{ $defaultDurasi === 3 ? 'selected' : '' }}>3 Hari 2 Malam (Populer)</option>
                        <option value="4" {{ $defaultDurasi === 4 ? 'selected' : '' }}>4 Hari 3 Malam</option>
                        <option value="5" {{ $defaultDurasi === 5 ? 'selected' : '' }}>5 Hari 4 Malam</option>
                        <option value="7" {{ $defaultDurasi === 7 ? 'selected' : '' }}>7 Hari (1 Minggu Penuh)</option>
                        <option value="10" {{ $defaultDurasi === 10 ? 'selected' : '' }}>10 Hari (Long Trip)</option>
                        <option value="14" {{ $defaultDurasi === 14 ? 'selected' : '' }}>14 Hari (Maksimal)</option>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-6">
                <!-- Jumlah Orang -->
                <div>
                    <label for="aiJumlahOrang" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Jumlah Wisatawan (Orang)
                    </label>
                    <div class="relative">
                        <input type="number" id="aiJumlahOrang" name="jumlah_orang" min="1" max="50"
                               value="{{ $restoredDraft['jumlah_orang'] ?? 2 }}"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-3 pr-16 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <span class="absolute right-4 top-3.5 text-xs text-slate-600 font-bold">Orang</span>
                    </div>
                </div>

                <!-- Gaya Liburan -->
                <div>
                    <label for="aiTipe" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Gaya / Tipe Liburan <span class="text-red-500">*</span>
                    </label>
                    @php $defaultTipe = $restoredDraft['tipe_key'] ?? 'santai'; @endphp
                    <select id="aiTipe" name="tipe_liburan" class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <option value="santai" {{ $defaultTipe === 'santai' ? 'selected' : '' }}>🌴 Santai & Healing</option>
                        <option value="petualang" {{ $defaultTipe === 'petualang' ? 'selected' : '' }}>⛰️ Petualang & Outdoor</option>
                        <option value="kuliner" {{ $defaultTipe === 'kuliner' ? 'selected' : '' }}>🍜 Kuliner & Hunting Makanan</option>
                        <option value="keluarga" {{ $defaultTipe === 'keluarga' ? 'selected' : '' }}>👨‍👩‍👧‍👦 Keluarga & Ramah Anak</option>
                        <option value="hemat" {{ $defaultTipe === 'hemat' ? 'selected' : '' }}>🎒 Backpacker Hemat</option>
                        <option value="mewah" {{ $defaultTipe === 'mewah' ? 'selected' : '' }}>💎 Liburan Mewah & Nyaman</option>
                    </select>
                </div>

                <!-- Budget Anggaran -->
                <div>
                    <label for="aiAnggaran" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Target Anggaran (Opsional)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 font-bold text-slate-600 text-sm pointer-events-none">
                            Rp
                        </span>
                        <input type="number" id="aiAnggaran" name="anggaran" min="0" step="1"
                               value="{{ $restoredDraft['rekomendasi_total_anggaran'] ?? ($selectedTrip ? (int)$selectedTrip->anggaran : '') }}"
                               placeholder="Contoh: 5000000"
                               class="w-full border border-slate-200 rounded-2xl pl-12 pr-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>
                </div>
            </div>

            <!-- Submit Button & Quick Chips -->
            <div class="pt-2">
                <button type="submit" id="generateBtn"
                        class="w-full bg-linear-to-r from-emerald-700 to-teal-800 hover:from-emerald-800 hover:to-teal-900 text-white font-bold py-3.5 px-6 rounded-2xl shadow-md transition transform active:scale-98 flex items-center justify-center gap-2 text-sm md:text-base cursor-pointer">
                    <span id="btnIcon">✨</span>
                    <span id="btnText">Generate Itinerary Otomatis Sekarang</span>
                </button>
            </div>

            <!-- Quick destination chips -->
            <div class="pt-1 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-600 font-semibold">Coba cepat:</span>
                @foreach(['Bali', 'Lombok', 'Yogyakarta', 'Labuan Bajo', 'Bandung', 'Tokyo, Jepang', 'Swiss'] as $suggested)
                    <button type="button" data-quick-dest="{{ $suggested }}"
                            class="ai-quick-dest px-3 py-1 rounded-full bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-600 transition font-medium cursor-pointer">
                        {{ $suggested }}
                    </button>
                @endforeach
            </div>
        </form>
    </div>

    <!-- Loading State (hidden initially) -->
    <div id="aiLoading" class="hidden text-center py-16 bg-white rounded-3xl border border-slate-200/80 shadow-xs mb-10">
        <div class="inline-block animate-spin text-4xl mb-4">🪄</div>
        <h3 class="text-xl font-extrabold text-slate-800">Menyusun Itinerary Terbaik...</h3>
        <p class="text-slate-500 text-sm mt-1">AI sedang menganalisis rute, rekomendasi spot wisata terbaik, dan kalkulasi estimasi biaya.</p>
        <div class="max-w-xs mx-auto mt-4 bg-slate-100 rounded-full h-1.5 overflow-hidden">
            <div class="bg-emerald-600 h-1.5 rounded-full animate-pulse w-3/4"></div>
        </div>
    </div>

    <!-- AI Output Container (hidden initially) -->
    <div id="aiResult" class="hidden space-y-8">
        <!-- Summary Box -->
        <div class="bg-linear-to-br from-emerald-900 via-teal-900 to-slate-900 text-white p-6 sm:p-8 md:p-10 rounded-3xl shadow-xl relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white/10 backdrop-blur-md text-emerald-300 border border-white/10">
                        <span>✨</span> Rekomendasi Rencana AI
                    </span>
                    <span id="resTipeBadge" class="text-xs font-bold bg-emerald-500/20 text-emerald-200 px-3 py-1 rounded-full border border-emerald-400/20"></span>
                </div>

                <h2 id="resTitle" class="text-2xl md:text-4xl font-extrabold tracking-tight"></h2>
                <p id="resSummary" class="text-slate-200 text-sm md:text-base mt-3 leading-relaxed max-w-3xl"></p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6 pt-6 border-t border-white/10">
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Durasi & Peserta</span>
                        <span id="resDurationParty" class="text-lg font-extrabold text-white mt-0.5 block"></span>
                    </div>
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Estimasi Total Biaya Kegiatan</span>
                        <span id="resTotalKegiatan" class="text-lg font-extrabold text-white mt-0.5 block"></span>
                    </div>
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Saran Total Anggaran (Hotel + Makan + Transport)</span>
                        <span id="resTotalAnggaran" class="text-lg font-extrabold text-amber-300 mt-0.5 block"></span>
                    </div>
                </div>

                <!-- 1-Click Save to Trip Action (authenticated saves directly, guest saves draft & redirects to login) -->
                <div class="mt-8 flex flex-wrap items-center gap-3 pt-6 border-t border-white/10">
                    <form id="saveAiTripForm" action="{{ Auth::check() ? route('ai.save-trip') : route('ai.draft') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="nama_perjalanan" id="saveTripName">
                        <input type="hidden" name="destinasi" id="saveTripDestinasi">
                        <input type="hidden" name="tanggal_mulai" id="saveTripTanggalMulai">
                        <input type="hidden" name="tanggal_selesai" id="saveTripTanggalSelesai">
                        <input type="hidden" name="anggaran" id="saveTripAnggaran">
                        <input type="hidden" name="catatan" id="saveTripCatatan">
                        <input type="hidden" name="itineraries_json" id="saveTripItinerariesJson">
                        @guest
                            <input type="hidden" name="jumlah_orang" id="saveTripJumlahOrang">
                            <input type="hidden" name="tipe_key" id="saveTripTipeKey">
                            <input type="hidden" name="tipe_liburan_label" id="saveTripTipeLabel">
                            <input type="hidden" name="ringkasan_ai" id="saveTripRingkasan">
                            <input type="hidden" name="tips_json" id="saveTripTipsJson">
                        @endguest

                        <button type="submit" id="saveAiTripBtn"
                                class="inline-flex items-center gap-2 bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-extrabold px-6 py-3.5 rounded-2xl text-sm transition shadow-lg transform active:scale-95 cursor-pointer">
                            <span>{{ Auth::check() ? '💾' : '🔑' }}</span>
                            <span id="saveAiTripBtnText">{{ Auth::check() ? 'Simpan ke Perjalanan Saya (1-Klik)' : 'Masuk & Simpan Rencana Ini' }}</span>
                        </button>
                    </form>

                    <a id="customTripLink" href="{{ route('trips.create') }}" 
                       class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white font-bold px-5 py-3 rounded-2xl text-xs sm:text-sm transition border border-white/20">
                        <span>✏️ Sesuaikan Manual di Form Trip</span>
                    </a>

                    <button type="button" id="copyFullPlanBtn"
                            class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white font-bold px-5 py-3 rounded-2xl text-xs sm:text-sm transition border border-white/20 cursor-pointer">
                        <span>📋</span>
                        <span>Salin Semua Rencana</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Matched Destination Info (if available) -->
        <div id="resMatchedDestContainer" class="hidden bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center gap-6">
            <img id="resMatchedDestImg" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='144' height='112' viewBox='0 0 144 112'%3E%3Crect width='144' height='112' fill='%23ecfdf5'/%3E%3C/svg%3E" alt="Preview destinasi rekomendasi" class="w-full sm:w-36 h-28 object-cover rounded-2xl">
            <div class="flex-1 text-center sm:text-left">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Rekomendasi Destinasi Resmi Triply</span>
                <h3 id="resMatchedDestTitle" class="text-lg font-bold text-slate-900 mt-0.5"></h3>
                <p id="resMatchedDestLocation" class="text-xs text-slate-500 mt-0.5"></p>
                <div class="mt-3 flex items-center justify-center sm:justify-start gap-3">
                    <a id="resMatchedDestLink" href="" class="text-xs font-bold text-emerald-700 hover:underline">
                        Lihat Panduan Destinasi Lengkap →
                    </a>
                </div>
            </div>
        </div>

        <!-- Schedule by Day -->
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <h3 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <span>🗓️</span> Jadwal Detail Hari per Hari
                </h3>
                <span id="resDaysCount" class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full"></span>
            </div>

            <div id="resDaysContainer" class="space-y-4"></div>
        </div>

        <!-- Smart Travel Tips -->
        <div class="bg-amber-50/80 border border-amber-200/80 p-6 md:p-8 rounded-3xl">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xl">💡</span>
                    <h4 class="font-extrabold text-slate-900 text-base">Tips Pintar dari Asisten AI Triply</h4>
                </div>
                <button type="button" id="copyTipsBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold text-xs transition cursor-pointer">
                    <span>📋</span>
                    <span>Salin Tips</span>
                </button>
            </div>
            <ul id="resTipsList" class="space-y-2 text-sm text-slate-700"></ul>
        </div>
    </div>
</div>

<!-- Floating Copy Toast Notification -->
<div id="copyToast" class="fixed bottom-6 right-6 z-50 hidden items-center gap-2.5 bg-slate-900 text-white px-5 py-3.5 rounded-2xl shadow-xl text-xs sm:text-sm font-bold transition-all">
    <span>✅</span>
    <span id="copyToastMsg">Teks berhasil disalin ke clipboard!</span>
</div>
@endsection


@include('ai.partials.scripts')
