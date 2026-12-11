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
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 rounded-xl text-xs md:text-sm font-bold transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    @if ($feedbackMessage)
        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span>✅</span>
                <span>{{ $feedbackMessage }}</span>
            </div>
            <button type="button" wire:click="dismissFeedback" aria-label="Tutup notifikasi" class="text-emerald-700 hover:text-emerald-900 font-bold text-lg px-1 cursor-pointer">&times;</button>
        </div>
    @endif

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

            <!-- Stats Overview Badges (Real-Time Livewire) -->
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

        <!-- Public Shareable Link Controls (Livewire) -->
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
                    <button type="button" wire:click="toggleShare" wire:loading.attr="disabled" wire:target="toggleShare"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer {{ $trip->is_shared ? 'bg-red-50 hover:bg-red-100 text-red-700 border border-red-200' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }}">
                        {{ $trip->is_shared ? 'Nonaktifkan Link' : '✨ Aktifkan Link Berbagi' }}
                    </button>

                    @if($trip->is_shared && $trip->share_url)
                        <button type="button" wire:click="regenerateShareToken"
                                wire:confirm="Buat link berbagi baru? Link lama tidak akan dapat diakses lagi."
                                class="px-3 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                title="Buat ulang token link">
                            🔄 Reset Link
                        </button>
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

    <!-- Navigation Tabs (Livewire Reactive) -->
    <div class="flex items-center gap-2 mb-8 border-b border-slate-200 overflow-x-auto pb-1" role="tablist" aria-label="Bagian detail perjalanan">
        <button type="button" wire:click="switchTab('itinerary')" id="tabBtn-itinerary" role="tab"
                aria-selected="{{ $activeTab === 'itinerary' ? 'true' : 'false' }}" aria-controls="tabContent-itinerary"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap cursor-pointer {{ $activeTab === 'itinerary' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200' }}">
            <span>🗓️</span>
            <span>Jadwal Itinerary</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'itinerary' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $trip->itineraries->count() }}</span>
        </button>

        <button type="button" wire:click="switchTab('expenses')" id="tabBtn-expenses" role="tab"
                aria-selected="{{ $activeTab === 'expenses' ? 'true' : 'false' }}" aria-controls="tabContent-expenses"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap cursor-pointer {{ $activeTab === 'expenses' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200' }}">
            <span>💰</span>
            <span>Expense Tracker</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'expenses' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $expenses->count() }}</span>
        </button>

        <button type="button" wire:click="switchTab('packing')" id="tabBtn-packing" role="tab"
                aria-selected="{{ $activeTab === 'packing' ? 'true' : 'false' }}" aria-controls="tabContent-packing"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap cursor-pointer {{ $activeTab === 'packing' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200' }}">
            <span>🧳</span>
            <span>Packing Checklist</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'packing' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-800' }}">{{ $packingPercentage }}%</span>
        </button>

        <button type="button" wire:click="switchTab('map')" id="tabBtn-map" role="tab"
                aria-selected="{{ $activeTab === 'map' ? 'true' : 'false' }}" aria-controls="tabContent-map"
                class="tab-btn px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center gap-2 whitespace-nowrap cursor-pointer {{ $activeTab === 'map' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-transparent hover:border-slate-200' }}">
            <span>🗺️</span>
            <span>Peta Rute Perjalanan</span>
        </button>
    </div>

    @include('livewire.trip-detail.tab-itinerary')

    @include('livewire.trip-detail.tab-expenses')

    @include('livewire.trip-detail.tab-packing')

    <!-- TAB 4: INTERACTIVE ROUTE MAP -->
    <div id="tabContent-map" class="tab-content space-y-6 {{ $activeTab === 'map' ? '' : 'hidden' }}">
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

            <!-- Route Map Canvas (protected from Livewire DOM morphing) -->
            <div wire:ignore>
                <div id="routeMap" class="w-full h-[450px] sm:h-[520px] rounded-2xl border border-slate-200 overflow-hidden relative z-0"></div>
            </div>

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

    @include('livewire.trip-detail.modals')

    <script>
        window.__triplyMapPayload = @json($mapPayload);
    </script>
</div>
