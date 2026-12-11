<div class="max-w-7xl mx-auto px-6 md:px-12 py-12">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 bg-emerald-100 text-emerald-800 text-xs font-bold uppercase tracking-wider px-3.5 py-1.5 rounded-full mb-3">
                <span>🌍</span> DAFTAR DESTINASI WISATA
            </div>
            <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight">
                Pilihan Destinasi Wisata
            </h1>
            <p class="text-slate-600 text-base md:text-lg mt-3 leading-relaxed">
                Jelajahi berbagai destinasi impian di <strong>Indonesia</strong> maupun <strong>Mancanegara</strong> lengkap dengan informasi, deskripsi, estimasi biaya, dan tips perjalanan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @auth
                <a href="{{ route('favorites.index') }}"
                   class="inline-flex items-center gap-2 bg-pink-50 hover:bg-pink-100 text-pink-700 border border-pink-200 px-4 py-3 rounded-2xl text-xs sm:text-sm font-bold shadow-2xs transition">
                    <span>❤️</span>
                    <span>Favorit Saya ({{ count($this->favoriteIds) }})</span>
                </a>
            @endauth

            @if(Auth::check() && Auth::user()->isAdmin())
                <a href="{{ route('admin.destinations.create') }}"
                   class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-5 py-3 rounded-2xl text-xs sm:text-sm font-bold shadow-md transition">
                    <span>⚙️ + Tambah Destinasi (Admin)</span>
                </a>
            @endif
        </div>
    </div>

    @if($feedbackMessage)
        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span>✅</span>
                <span>{{ $feedbackMessage }}</span>
            </div>
            <button type="button" wire:click="dismissFeedback" aria-label="Tutup notifikasi" class="text-emerald-700 hover:text-emerald-900 font-bold text-lg px-1 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Filter & Search Bar -->
    <div class="bg-white p-5 md:p-6 rounded-3xl border border-slate-200/80 shadow-xs mb-10 space-y-4">
        <!-- Wilayah Tabs -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-2 bg-slate-100 p-1.5 rounded-2xl w-full sm:w-auto overflow-x-auto">
                <button type="button" wire:click="setWilayah('all')"
                        class="px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition whitespace-nowrap cursor-pointer {{ $wilayah === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    🌐 Semua Destinasi ({{ $this->stats['total'] }})
                </button>
                <button type="button" wire:click="setWilayah('domestik')"
                        class="px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition whitespace-nowrap cursor-pointer {{ $wilayah === 'domestik' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    🇮🇩 Domestik ({{ $this->stats['domestik'] }})
                </button>
                <button type="button" wire:click="setWilayah('internasional')"
                        class="px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition whitespace-nowrap cursor-pointer {{ $wilayah === 'internasional' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    ✈️ Luar Negeri ({{ $this->stats['internasional'] }})
                </button>
            </div>

            <!-- Live Search Input -->
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" wire:model.live.debounce.300ms="search" name="q" value="{{ $search }}" placeholder="Cari destinasi atau lokasi..."
                       class="w-full pl-10 pr-9 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <span wire:loading wire:target="search,setWilayah,setKategori,resetFilters"
                      class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-emerald-600 font-bold">
                    ⏳
                </span>
            </div>
        </div>

        <!-- Category Filter Pills -->
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider mr-1">Kategori:</span>
            @foreach([
                'all' => 'Semua',
                'pantai' => '🏖️ Pantai & Bahari',
                'alam' => '⛰️ Alam & Gunung',
                'budaya' => '🏛️ Budaya & Sejarah',
                'kota' => '🏙️ Kota & Belanja',
                'religi' => '🕌 Wisata Religi',
            ] as $catKey => $catLabel)
                <button type="button" wire:key="cat-{{ $catKey }}" wire:click="setKategori('{{ $catKey }}')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer {{ $kategori === $catKey ? 'bg-emerald-700 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $catLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Destinations Grid -->
    @if($this->destinations->isEmpty())
        <div class="text-center py-16 bg-white rounded-3xl border border-dashed border-slate-200">
            <p class="text-4xl mb-3">🔍</p>
            <h3 class="text-lg font-bold text-slate-800">Tidak Ada Destinasi yang Cocok</h3>
            <p class="text-slate-500 text-sm mt-1">Coba gunakan kata kunci pencarian lain atau reset filter kategori.</p>
            <button type="button" wire:click="resetFilters"
                    class="inline-block mt-4 bg-emerald-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-emerald-800 cursor-pointer">
                Reset Semua Filter →
            </button>
        </div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8" wire:loading.class="opacity-60" wire:target="search,setWilayah,setKategori,resetFilters,gotoPage,nextPage,previousPage">
            @foreach($this->destinations as $dest)
                <article wire:key="destination-{{ $dest->id }}" class="bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                    <div>
                        <!-- Destination Image & Badges -->
                        <div class="relative h-56 overflow-hidden">
                            <img src="{{ $dest->image_url }}"
                                 alt="Foto wisata {{ $dest->nama }}"
                                 width="800" height="533"
                                 loading="lazy"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500">

                            <!-- Region Badge -->
                            <span class="absolute top-3 left-3 text-white text-xs font-bold px-3 py-1 rounded-full backdrop-blur-xs {{ $dest->wilayah === 'domestik' ? 'bg-emerald-800/90' : 'bg-blue-800/90' }}">
                                {{ $dest->wilayah === 'domestik' ? '🇮🇩 Domestik' : '✈️ Luar Negeri' }} • {{ ucfirst($dest->kategori) }}
                            </span>

                            <!-- Rating Badge -->
                            <span class="absolute top-3 right-16 bg-white/95 text-slate-900 text-xs font-bold px-2.5 py-1.5 rounded-full shadow-xs">
                                ⭐ {{ $dest->rating }}
                            </span>

                            <!-- Favorite Toggle Button (Livewire) -->
                            @auth
                                @php $isFav = in_array($dest->id, $this->favoriteIds, true); @endphp
                                <button type="button"
                                        wire:click="toggleFavorite({{ $dest->id }})"
                                        aria-label="{{ $isFav ? 'Hapus ' . $dest->nama . ' dari favorit' : 'Simpan ' . $dest->nama . ' ke favorit' }}"
                                        class="absolute top-3 right-3 z-10 w-10 h-10 rounded-full bg-white/95 shadow-md flex items-center justify-center hover:scale-105 transition cursor-pointer {{ $isFav ? 'text-red-500' : 'text-slate-400 hover:text-red-500' }}"
                                        title="{{ $isFav ? 'Hapus dari favorit' : 'Simpan ke favorit' }}">
                                    <svg class="w-5 h-5 {{ $isFav ? 'fill-current text-red-500' : 'stroke-current fill-none' }}" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('login') }}"
                                   aria-label="Masuk untuk menyimpan {{ $dest->nama }} ke favorit"
                                   class="absolute top-3 right-3 z-10 w-10 h-10 rounded-full bg-white/95 text-slate-400 hover:text-red-500 shadow-md flex items-center justify-center hover:scale-105 transition"
                                   title="Masuk untuk menyimpan favorit">
                                    <svg class="w-5 h-5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </a>
                            @endauth
                        </div>

                        <!-- Content -->
                        <div class="p-6">
                            <p class="text-xs font-bold uppercase tracking-wider mb-1 {{ $dest->wilayah === 'domestik' ? 'text-emerald-700' : 'text-blue-700' }}">
                                📍 {{ $dest->lokasi }}
                            </p>

                            <h2 class="text-2xl font-bold text-slate-900 mb-2 group-hover:text-emerald-700 transition">
                                <a href="{{ route('destinasi.show', $dest) }}">
                                    {{ $dest->nama }}
                                </a>
                            </h2>

                            <p class="text-slate-600 text-sm leading-relaxed mb-4 line-clamp-3">
                                {{ $dest->deskripsi }}
                            </p>

                            <div class="flex items-center justify-between text-xs text-slate-600 py-3 border-y border-slate-100">
                                <span>💰 {{ $dest->estimasi_biaya ?? 'Biaya bervariasi' }}</span>
                                <span>⏱️ {{ $dest->rekomendasi_durasi ?? '3-5 Hari' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="p-6 pt-0 flex items-center gap-2">
                        <a href="{{ route('destinasi.show', $dest) }}"
                           class="flex-1 text-center py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition">
                            Detail Lengkap
                        </a>
                        <a href="{{ route('trips.create', ['destinasi' => $dest->nama]) }}"
                           class="flex-1 text-center py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs shadow-xs transition">
                            Pilih & Rencanakan →
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-12">
            {{ $this->destinations->links() }}
        </div>
    @endif
</div>
