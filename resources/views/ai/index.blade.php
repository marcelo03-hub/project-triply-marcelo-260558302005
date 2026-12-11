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
                        <span class="absolute right-4 top-3.5 text-xs text-slate-400 font-bold">Orang</span>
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
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 font-bold text-slate-400 text-sm pointer-events-none">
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
                        class="w-full bg-linear-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold py-3.5 px-6 rounded-2xl shadow-md transition transform active:scale-98 flex items-center justify-center gap-2 text-sm md:text-base cursor-pointer">
                    <span id="btnIcon">✨</span>
                    <span id="btnText">Generate Itinerary Otomatis Sekarang</span>
                </button>
            </div>

            <!-- Quick destination chips -->
            <div class="pt-1 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-400 font-semibold">Coba cepat:</span>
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
            <img id="resMatchedDestImg" src="" alt="" class="w-full sm:w-36 h-28 object-cover rounded-2xl">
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

@push('scripts')
<script>
    let currentAiData = null;

    document.querySelectorAll('.ai-quick-dest').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('aiDestinasi').value = btn.dataset.quickDest || '';
        });
    });

    const closeAiErrorBtn = document.getElementById('closeAiErrorBtn');
    if (closeAiErrorBtn) {
        closeAiErrorBtn.addEventListener('click', () => {
            document.getElementById('aiErrorBanner').classList.add('hidden');
        });
    }

    document.getElementById('aiTripForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = document.getElementById('generateBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        const loading = document.getElementById('aiLoading');
        const result = document.getElementById('aiResult');
        const errorBanner = document.getElementById('aiErrorBanner');
        const errorMessage = document.getElementById('aiErrorMessage');

        errorBanner.classList.add('hidden');
        submitBtn.disabled = true;
        btnText.textContent = 'AI Sedang Menyusun...';
        btnIcon.textContent = '⏳';
        loading.classList.remove('hidden');
        result.classList.add('hidden');

        try {
            const formData = new FormData(form);
            const response = await fetch("{{ route('ai.generate') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json',
                },
                body: formData
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                errorMessage.textContent = data.message || 'Gagal menyusun itinerary. Pastikan data form sudah lengkap dan benar.';
                errorBanner.classList.remove('hidden');
                errorBanner.scrollIntoView({ behavior: 'smooth' });
                return;
            }

            currentAiData = data.data;
            renderAiResult(data.data, true);
        } catch (err) {
            console.error(err);
            errorMessage.textContent = 'Terjadi kesalahan sistem saat menghubungi layanan AI. Silakan coba sesaat lagi.';
            errorBanner.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            btnText.textContent = 'Generate Itinerary Otomatis Sekarang';
            btnIcon.textContent = '✨';
            loading.classList.add('hidden');
        }
    });

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function createSafeActivityCard(act) {
        const card = document.createElement('div');
        card.className = 'p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs';

        const left = document.createElement('div');
        left.className = 'flex-1 min-w-0';

        const topRow = document.createElement('div');
        topRow.className = 'flex flex-wrap items-center gap-2 mb-1';

        const timeBadge = document.createElement('span');
        timeBadge.className = 'font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px]';
        timeBadge.textContent = '⏰ ' + (act.waktu || '09:00');

        const titleSpan = document.createElement('span');
        titleSpan.className = 'font-bold text-slate-800 text-sm break-words';
        titleSpan.textContent = act.kegiatan || '';

        topRow.appendChild(timeBadge);
        topRow.appendChild(titleSpan);
        left.appendChild(topRow);

        const locP = document.createElement('p');
        locP.className = 'text-slate-500 flex items-center gap-1 mt-0.5 break-words';
        const locPin = document.createElement('span');
        locPin.textContent = '📍';
        const locText = document.createElement('span');
        locText.textContent = act.lokasi || '';
        locP.appendChild(locPin);
        locP.appendChild(locText);
        left.appendChild(locP);

        if (act.catatan) {
            const noteP = document.createElement('p');
            noteP.className = 'text-slate-400 italic mt-1 break-words';
            noteP.textContent = '💬 ' + act.catatan;
            left.appendChild(noteP);
        }

        const right = document.createElement('div');
        right.className = 'shrink-0 text-left sm:text-right';

        const costBadge = document.createElement('span');
        costBadge.className = 'inline-block px-3 py-1 rounded-xl bg-white border border-slate-200 font-extrabold text-emerald-700';
        costBadge.textContent = formatRupiah(act.estimasi_biaya || 0);
        right.appendChild(costBadge);

        card.appendChild(left);
        card.appendChild(right);

        return card;
    }

    function renderAiResult(data, shouldScroll = true) {
        currentAiData = data;

        document.getElementById('resTitle').textContent = `${data.durasi_hari} Hari di ${data.destinasi}`;
        document.getElementById('resTipeBadge').textContent = data.tipe_liburan;
        document.getElementById('resSummary').textContent = data.ringkasan_ai;
        document.getElementById('resDurationParty').textContent = `${data.durasi_hari} Hari • ${data.jumlah_orang} Orang`;
        document.getElementById('resTotalKegiatan').textContent = formatRupiah(data.estimasi_total_kegiatan);
        document.getElementById('resTotalAnggaran').textContent = formatRupiah(data.rekomendasi_total_anggaran);
        document.getElementById('resDaysCount').textContent = `${data.durasi_hari} Hari Rencana`;

        // Direct create trip link with prefill parameters
        const customTripLink = document.getElementById('customTripLink');
        customTripLink.href = `{{ route('trips.create') }}?destinasi=${encodeURIComponent(data.destinasi)}&anggaran=${encodeURIComponent(data.rekomendasi_total_anggaran)}`;

        // Populate save / draft form inputs safely via .value
        const saveTripName = document.getElementById('saveTripName');
        if (saveTripName) {
            saveTripName.value = data.nama_perjalanan || `Liburan ke ${data.destinasi} (${data.tipe_liburan})`;
            document.getElementById('saveTripDestinasi').value = data.destinasi;
            document.getElementById('saveTripTanggalMulai').value = data.tanggal_mulai;
            document.getElementById('saveTripTanggalSelesai').value = data.tanggal_selesai;
            document.getElementById('saveTripAnggaran').value = data.rekomendasi_total_anggaran;
            document.getElementById('saveTripCatatan').value = data.catatan || (`${data.ringkasan_ai}\n\nTips:\n- ` + (data.tips || []).join('\n- '));
            document.getElementById('saveTripItinerariesJson').value = JSON.stringify(data.days || []);

            const paxEl = document.getElementById('saveTripJumlahOrang');
            if (paxEl) paxEl.value = data.jumlah_orang || 1;
            const tipeKeyEl = document.getElementById('saveTripTipeKey');
            if (tipeKeyEl) tipeKeyEl.value = data.tipe_key || 'santai';
            const labelEl = document.getElementById('saveTripTipeLabel');
            if (labelEl) labelEl.value = data.tipe_liburan || '';
            const sumEl = document.getElementById('saveTripRingkasan');
            if (sumEl) sumEl.value = data.ringkasan_ai || '';
            const tipsEl = document.getElementById('saveTripTipsJson');
            if (tipsEl) tipsEl.value = JSON.stringify(data.tips || []);
        }

        // Matched Destination Card
        const matchedContainer = document.getElementById('resMatchedDestContainer');
        if (data.matched_destination) {
            document.getElementById('resMatchedDestTitle').textContent = data.matched_destination.nama;
            document.getElementById('resMatchedDestLocation').textContent = `📍 ${data.matched_destination.lokasi} • ⭐ ${data.matched_destination.rating}`;
            const matchedImg = document.getElementById('resMatchedDestImg');
            matchedImg.src = data.matched_destination.image_url;
            matchedImg.alt = data.matched_destination.nama;
            document.getElementById('resMatchedDestLink').href = `/destinasi/${encodeURIComponent(data.matched_destination.slug)}`;
            matchedContainer.classList.remove('hidden');
        } else {
            matchedContainer.classList.add('hidden');
        }

        // Days container (safe DOM construction — ZERO innerHTML)
        const daysContainer = document.getElementById('resDaysContainer');
        daysContainer.replaceChildren();

        (data.days || []).forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between pb-3 border-b border-slate-100 mb-4';

            const headerInner = document.createElement('div');
            headerInner.className = 'flex items-center gap-2';

            const dayBadge = document.createElement('span');
            dayBadge.className = 'w-8 h-8 rounded-xl bg-emerald-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0';
            dayBadge.textContent = 'H' + day.hari_ke;

            const titleWrap = document.createElement('div');
            const dayTitle = document.createElement('h4');
            dayTitle.className = 'font-extrabold text-slate-900 text-sm sm:text-base';
            dayTitle.textContent = day.judul || ('Hari ke-' + day.hari_ke);

            const dayCost = document.createElement('span');
            dayCost.className = 'text-xs text-slate-400 font-semibold';
            dayCost.textContent = 'Total Biaya Hari Ini: ' + formatRupiah(day.total_estimasi || 0);

            titleWrap.appendChild(dayTitle);
            titleWrap.appendChild(dayCost);
            headerInner.appendChild(dayBadge);
            headerInner.appendChild(titleWrap);
            header.appendChild(headerInner);

            const actList = document.createElement('div');
            actList.className = 'space-y-2.5';

            (day.activities || []).forEach(act => {
                actList.appendChild(createSafeActivityCard(act));
            });

            dayCard.appendChild(header);
            dayCard.appendChild(actList);
            daysContainer.appendChild(dayCard);
        });

        // Tips List (safe DOM construction)
        const tipsList = document.getElementById('resTipsList');
        tipsList.replaceChildren();
        (data.tips || []).forEach(tip => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2';

            const icon = document.createElement('span');
            icon.className = 'text-amber-500 font-bold shrink-0';
            icon.textContent = '✔';

            const tipText = document.createElement('span');
            tipText.textContent = tip;

            li.appendChild(icon);
            li.appendChild(tipText);
            tipsList.appendChild(li);
        });

        // Show result & scroll into view smoothly
        const resultSection = document.getElementById('aiResult');
        resultSection.classList.remove('hidden');
        if (shouldScroll) {
            resultSection.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Save AI Trip form handler
    const saveAiTripForm = document.getElementById('saveAiTripForm');
    if (saveAiTripForm) {
        saveAiTripForm.addEventListener('submit', function() {
            const saveBtn = document.getElementById('saveAiTripBtn');
            const saveBtnText = document.getElementById('saveAiTripBtnText');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Memproses...';
            }
        });
    }

    let copyToastTimer = null;

    function showCopyToast(message) {
        const toast = document.getElementById('copyToast');
        const msgEl = document.getElementById('copyToastMsg');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('flex');

        if (copyToastTimer) {
            clearTimeout(copyToastTimer);
        }
        copyToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3000);
    }

    async function copyTextToClipboard(text, btn, toastMsg) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                textArea.setAttribute('readonly', '');
                textArea.style.position = 'fixed';
                textArea.style.left = '-9999px';
                textArea.style.top = '0';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                textArea.setSelectionRange(0, 99999);
                document.execCommand('copy');
                document.body.removeChild(textArea);
            }

            if (btn) {
                const originalNodes = Array.from(btn.childNodes).map(n => n.cloneNode(true));
                btn.textContent = '✅ Tersalin!';
                setTimeout(() => {
                    btn.replaceChildren(...originalNodes);
                }, 2000);
            }
            showCopyToast(toastMsg || 'Teks berhasil disalin ke clipboard!');
        } catch (err) {
            console.error('Copy failed:', err);
            showCopyToast('Gagal menyalin otomatis. Silakan salin manual.');
        }
    }

    const copyTipsBtn = document.getElementById('copyTipsBtn');
    if (copyTipsBtn) {
        copyTipsBtn.addEventListener('click', () => {
            if (!currentAiData || !currentAiData.tips) return;
            const text = `💡 Tips Perjalanan AI Triply (${currentAiData.destinasi}):\n` +
                currentAiData.tips.map((t, i) => `${i + 1}. ${t}`).join('\n');
            copyTextToClipboard(text, copyTipsBtn, 'Tips perjalanan AI berhasil disalin ke clipboard!');
        });
    }

    const copyFullPlanBtn = document.getElementById('copyFullPlanBtn');
    if (copyFullPlanBtn) {
        copyFullPlanBtn.addEventListener('click', () => {
            if (!currentAiData) return;
            const d = currentAiData;
            const lines = [
                '✨ RENCANA PERJALANAN TRIPLY AI',
                `Destinasi: ${d.destinasi}`,
                `Durasi: ${d.durasi_hari} Hari (${d.jumlah_orang} Orang)`,
                `Gaya Liburan: ${d.tipe_liburan}`,
                `Saran Total Anggaran: ${formatRupiah(d.rekomendasi_total_anggaran)}`,
                '',
                `Ringkasan: ${d.ringkasan_ai}`,
                '',
                '🗓️ JADWAL HARIAN:'
            ];

            (d.days || []).forEach(day => {
                lines.push(`\n--- ${day.judul} ---`);
                (day.activities || []).forEach(act => {
                    lines.push(`• [${act.waktu}] ${act.kegiatan} (${act.lokasi}) - ${formatRupiah(act.estimasi_biaya)}`);
                });
            });

            lines.push('\n💡 TIPS PERJALANAN:');
            (d.tips || []).forEach((tip, i) => lines.push(`${i + 1}. ${tip}`));

            copyTextToClipboard(lines.join('\n'), copyFullPlanBtn, 'Seluruh itinerary & tips AI berhasil disalin!');
        });
    }

    @if (!empty($restoredDraft))
        document.addEventListener('DOMContentLoaded', function() {
            renderAiResult(@json($restoredDraft), false);
        });
    @endif
</script>
@endpush
