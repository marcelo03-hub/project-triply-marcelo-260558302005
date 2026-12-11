<div class="max-w-5xl mx-auto px-6 md:px-12 py-10">
    <!-- Header -->
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-linear-to-r from-emerald-100 to-teal-100 text-emerald-800 border border-emerald-200 shadow-2xs mb-3">
            <span>✨</span> Triply Smart AI Engine • Livewire
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight">
            Asisten Perjalanan AI
        </h1>
        <p class="text-slate-600 text-sm md:text-base mt-2">
            Ketik destinasi impian, tanggal, jumlah orang, dan preferensi gaya liburanmu. AI akan menyusunkan jadwal itinerary harian, rekomendasi spot terbaik, serta rincian estimasi biaya secara instan.
        </p>
    </div>

    @if ($wasRestoredDraft)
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

    @if ($errorMessage)
        <div id="aiErrorBanner" class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-base">⚠️</span>
                <span id="aiErrorMessage">{{ $errorMessage }}</span>
            </div>
            <button type="button" wire:click="dismissError" aria-label="Tutup pesan error" class="text-red-500 hover:text-red-700 cursor-pointer">✕</button>
        </div>
    @endif

    <!-- AI Generator Input Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-md p-6 md:p-10 mb-10">
        <form id="aiTripForm" wire:submit="generate" class="space-y-6">
            <div class="grid md:grid-cols-3 gap-6">
                <!-- Destinasi -->
                <div class="md:col-span-1">
                    <label for="aiDestinasi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Destinasi Impian <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="aiDestinasi" wire:model="destinasi" name="destinasi" value="{{ $destinasi }}" required
                           placeholder="Contoh: Bali, Lombok, Yogyakarta, Tokyo..."
                           class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                    @error('destinasi')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label for="aiTanggalMulai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Mulai
                    </label>
                    <input type="date" id="aiTanggalMulai" wire:model="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggal_mulai }}"
                           class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                </div>

                <!-- Durasi Hari -->
                <div>
                    <label for="aiDurasi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Durasi Liburan <span class="text-red-500">*</span>
                    </label>
                    <select id="aiDurasi" wire:model="durasi_hari" name="durasi_hari" class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <option value="1">1 Hari (Day Trip)</option>
                        <option value="2">2 Hari (Weekend Getaway)</option>
                        <option value="3">3 Hari 2 Malam (Populer)</option>
                        <option value="4">4 Hari 3 Malam</option>
                        <option value="5">5 Hari 4 Malam</option>
                        <option value="7">7 Hari (1 Minggu Penuh)</option>
                        <option value="10">10 Hari (Long Trip)</option>
                        <option value="14">14 Hari (Maksimal)</option>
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
                        <input type="number" id="aiJumlahOrang" wire:model="jumlah_orang" name="jumlah_orang" min="1" max="50"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-3 pr-16 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <span class="absolute right-4 top-3.5 text-xs text-slate-600 font-bold">Orang</span>
                    </div>
                </div>

                <!-- Gaya Liburan -->
                <div>
                    <label for="aiTipe" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Gaya / Tipe Liburan <span class="text-red-500">*</span>
                    </label>
                    <select id="aiTipe" wire:model="tipe_liburan" name="tipe_liburan" class="w-full border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <option value="santai">🌴 Santai & Healing</option>
                        <option value="petualang">⛰️ Petualang & Outdoor</option>
                        <option value="kuliner">🍜 Kuliner & Hunting Makanan</option>
                        <option value="keluarga">👨‍👩‍👧‍👦 Keluarga & Ramah Anak</option>
                        <option value="hemat">🎒 Backpacker Hemat</option>
                        <option value="mewah">💎 Liburan Mewah & Nyaman</option>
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
                        <input type="number" id="aiAnggaran" wire:model="anggaran" name="anggaran" min="0" step="1"
                               placeholder="Contoh: 5000000"
                               class="w-full border border-slate-200 rounded-2xl pl-12 pr-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button type="submit" id="generateBtn" wire:loading.attr="disabled" wire:target="generate"
                        class="w-full bg-linear-to-r from-emerald-700 to-teal-800 hover:from-emerald-800 hover:to-teal-900 text-white font-bold py-3.5 px-6 rounded-2xl shadow-md transition transform active:scale-98 flex items-center justify-center gap-2 text-sm md:text-base cursor-pointer disabled:opacity-70">
                    <span wire:loading.remove wire:target="generate">✨ Generate Itinerary Otomatis Sekarang</span>
                    <span wire:loading wire:target="generate">⏳ AI Sedang Menyusun Itinerary...</span>
                </button>
            </div>

            <!-- Quick destination chips -->
            <div class="pt-1 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-600 font-semibold">Coba cepat:</span>
                @foreach(['Bali', 'Lombok', 'Yogyakarta', 'Labuan Bajo', 'Bandung', 'Tokyo, Jepang', 'Swiss'] as $suggested)
                    <button type="button" wire:key="chip-{{ $suggested }}" wire:click="selectDestination('{{ $suggested }}')"
                            class="ai-quick-dest px-3 py-1 rounded-full bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-600 transition font-medium cursor-pointer">
                        {{ $suggested }}
                    </button>
                @endforeach
            </div>
        </form>
    </div>

    <!-- Loading State -->
    <div id="aiLoading" wire:loading.flex wire:target="generate" class="flex-col items-center justify-center text-center py-16 bg-white rounded-3xl border border-slate-200/80 shadow-xs mb-10">
        <div class="inline-block animate-spin text-4xl mb-4">🪄</div>
        <h2 class="text-xl font-extrabold text-slate-800">Menyusun Itinerary Terbaik...</h2>
        <p class="text-slate-500 text-sm mt-1">AI sedang menganalisis rute, rekomendasi spot wisata terbaik, dan kalkulasi estimasi biaya.</p>
        <div class="w-full max-w-xs mx-auto mt-4 bg-slate-100 rounded-full h-1.5 overflow-hidden">
            <div class="bg-emerald-600 h-1.5 rounded-full animate-pulse w-3/4"></div>
        </div>
    </div>

    <!-- AI Output Container -->
    <div id="aiResult" wire:loading.class="hidden" wire:target="generate" class="{{ $plan ? 'space-y-8' : 'hidden space-y-8' }}">
        <!-- Summary Box -->
        <div class="bg-linear-to-br from-emerald-900 via-teal-900 to-slate-900 text-white p-6 sm:p-8 md:p-10 rounded-3xl shadow-xl relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white/10 backdrop-blur-md text-emerald-300 border border-white/10">
                        <span>✨</span> Rekomendasi Rencana AI
                    </span>
                    <span id="resTipeBadge" class="text-xs font-bold bg-emerald-500/20 text-emerald-200 px-3 py-1 rounded-full border border-emerald-400/20">
                        {{ $plan['tipe_liburan'] ?? '' }}
                    </span>
                </div>

                <h2 id="resTitle" class="text-2xl md:text-4xl font-extrabold tracking-tight">
                    @if($plan)
                        {{ $plan['durasi_hari'] }} Hari di {{ $plan['destinasi'] }}
                    @endif
                </h2>
                <p id="resSummary" class="text-slate-200 text-sm md:text-base mt-3 leading-relaxed max-w-3xl">
                    {{ $plan['ringkasan_ai'] ?? '' }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6 pt-6 border-t border-white/10">
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Durasi & Peserta</span>
                        <span id="resDurationParty" class="text-lg font-extrabold text-white mt-0.5 block">
                            @if($plan)
                                {{ $plan['durasi_hari'] }} Hari • {{ $plan['jumlah_orang'] ?? 1 }} Orang
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Estimasi Total Biaya Kegiatan</span>
                        <span id="resTotalKegiatan" class="text-lg font-extrabold text-white mt-0.5 block">
                            @if($plan)
                                Rp {{ number_format((float) ($plan['estimasi_total_kegiatan'] ?? 0), 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-xs text-emerald-300 font-semibold block uppercase tracking-wider">Saran Total Anggaran (Hotel + Makan + Transport)</span>
                        <span id="resTotalAnggaran" class="text-lg font-extrabold text-amber-300 mt-0.5 block">
                            @if($plan)
                                Rp {{ number_format((float) ($plan['rekomendasi_total_anggaran'] ?? 0), 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                </div>

                <!-- 1-Click Save to Trip Action -->
                <div class="mt-8 flex flex-wrap items-center gap-3 pt-6 border-t border-white/10">
                    <button type="button" id="saveAiTripBtn" wire:click="savePlan" wire:loading.attr="disabled" wire:target="savePlan"
                            class="inline-flex items-center gap-2 bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-extrabold px-6 py-3.5 rounded-2xl text-sm transition shadow-lg transform active:scale-95 cursor-pointer disabled:opacity-70">
                        <span>{{ Auth::check() ? '💾' : '🔑' }}</span>
                        <span wire:loading.remove wire:target="savePlan">
                            {{ Auth::check() ? 'Simpan ke Perjalanan Saya (1-Klik)' : 'Masuk & Simpan Rencana Ini' }}
                        </span>
                        <span wire:loading wire:target="savePlan">Memproses...</span>
                    </button>

                    <a id="customTripLink"
                       href="{{ $plan ? route('trips.create', ['destinasi' => $plan['destinasi'], 'anggaran' => $plan['rekomendasi_total_anggaran'] ?? 0]) : route('trips.create') }}"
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

        <!-- Matched Destination Info -->
        @if(!empty($plan['matched_destination']))
            <div id="resMatchedDestContainer" class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center gap-6">
                <img src="{{ $plan['matched_destination']['image_url'] }}"
                     alt="{{ $plan['matched_destination']['nama'] }}"
                     class="w-full sm:w-36 h-28 object-cover rounded-2xl">
                <div class="flex-1 text-center sm:text-left">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Rekomendasi Destinasi Resmi Triply</span>
                    <h3 class="text-lg font-bold text-slate-900 mt-0.5">{{ $plan['matched_destination']['nama'] }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        📍 {{ $plan['matched_destination']['lokasi'] }} • ⭐ {{ $plan['matched_destination']['rating'] }}
                    </p>
                    <div class="mt-3 flex items-center justify-center sm:justify-start gap-3">
                        <a href="{{ route('destinasi.show', $plan['matched_destination']['slug']) }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Lihat Panduan Destinasi Lengkap →
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <!-- Schedule by Day -->
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <h3 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <span>🗓️</span> Jadwal Detail Hari per Hari
                </h3>
                <span id="resDaysCount" class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full">
                    @if($plan)
                        {{ $plan['durasi_hari'] }} Hari Rencana
                    @endif
                </span>
            </div>

            <div id="resDaysContainer" class="space-y-4">
                @foreach(($plan['days'] ?? []) as $day)
                    <div wire:key="ai-day-{{ $day['hari_ke'] }}" class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0">
                                    H{{ $day['hari_ke'] }}
                                </span>
                                <div>
                                    <h4 class="font-extrabold text-slate-900 text-sm sm:text-base">
                                        {{ $day['judul'] ?? ('Hari ke-' . $day['hari_ke']) }}
                                    </h4>
                                    <span class="text-xs text-slate-400 font-semibold">
                                        Total Biaya Hari Ini: Rp {{ number_format((float) ($day['total_estimasi'] ?? 0), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @foreach(($day['activities'] ?? []) as $actIdx => $act)
                                <div wire:key="ai-act-{{ $day['hari_ke'] }}-{{ $actIdx }}" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px]">
                                                ⏰ {{ $act['waktu'] ?? '09:00' }}
                                            </span>
                                            <span class="font-bold text-slate-800 text-sm break-words">
                                                {{ $act['kegiatan'] ?? '' }}
                                            </span>
                                        </div>
                                        <p class="text-slate-500 flex items-center gap-1 mt-0.5 break-words">
                                            <span>📍</span>
                                            <span>{{ $act['lokasi'] ?? '' }}</span>
                                        </p>
                                        @if(!empty($act['catatan']))
                                            <p class="text-slate-400 italic mt-1 break-words">
                                                💬 {{ $act['catatan'] }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 text-left sm:text-right">
                                        <span class="inline-block px-3 py-1 rounded-xl bg-white border border-slate-200 font-extrabold text-emerald-700">
                                            Rp {{ number_format((float) ($act['estimasi_biaya'] ?? 0), 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Smart Travel Tips -->
        <div class="bg-amber-50/80 border border-amber-200/80 p-6 md:p-8 rounded-3xl">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xl">💡</span>
                    <h3 class="font-extrabold text-slate-900 text-base">Tips Pintar dari Asisten AI Triply</h3>
                </div>
                <button type="button" id="copyTipsBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold text-xs transition cursor-pointer">
                    <span>📋</span>
                    <span>Salin Tips</span>
                </button>
            </div>
            <ul id="resTipsList" class="space-y-2 text-sm text-slate-700">
                @foreach(($plan['tips'] ?? []) as $tipIdx => $tip)
                    <li wire:key="ai-tip-{{ $tipIdx }}" class="flex items-start gap-2">
                        <span class="text-amber-500 font-bold shrink-0">✔</span>
                        <span>{{ $tip }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <!-- Floating Copy Toast Notification -->
    <div id="copyToast" class="fixed bottom-6 right-6 z-50 hidden items-center gap-2.5 bg-slate-900 text-white px-5 py-3.5 rounded-2xl shadow-xl text-xs sm:text-sm font-bold transition-all">
        <span>✅</span>
        <span id="copyToastMsg">Teks berhasil disalin ke clipboard!</span>
    </div>

    <script>
        window.__triplyAiPlan = @json($plan);
    </script>
</div>
