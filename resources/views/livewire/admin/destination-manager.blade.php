<div class="max-w-7xl mx-auto px-6 md:px-12 py-10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">
                <span>🛡️ Panel Administrator</span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                Manajemen Destinasi Wisata
            </h1>
            <p class="text-slate-500 text-sm mt-1">
                Kelola semua data destinasi wisata domestik dan luar negeri secara real-time.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.users.index') }}"
               class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                👥 Kelola Pengguna
            </a>
            <a href="{{ route('admin.destinations.create') }}"
               class="inline-flex items-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition">
                <span>+</span> Tambah Destinasi
            </a>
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

    <!-- Filter & Search Bar (Livewire) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 mb-6 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="relative w-full md:w-96">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                🔍
            </span>
            <input type="text" wire:model.live.debounce.300ms="search" name="q" value="{{ $search }}" placeholder="Cari nama atau lokasi..."
                   class="w-full pl-10 pr-9 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <span wire:loading wire:target="search,setWilayah,resetFilters"
                  class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-emerald-600 font-bold">
                ⏳
            </span>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            <span class="text-xs font-bold text-slate-400">Wilayah:</span>
            <button type="button" wire:click="setWilayah('')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $wilayah === '' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </button>
            <button type="button" wire:click="setWilayah('domestik')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $wilayah === 'domestik' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                🇮🇩 Domestik
            </button>
            <button type="button" wire:click="setWilayah('internasional')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $wilayah === 'internasional' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                ✈️ Luar Negeri
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto" wire:loading.class="opacity-60" wire:target="search,setWilayah,resetFilters,gotoPage,nextPage,previousPage">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-4 px-6">Destinasi</th>
                        <th class="py-4 px-6">Wilayah / Kategori</th>
                        <th class="py-4 px-6">Estimasi Biaya</th>
                        <th class="py-4 px-6">Rating</th>
                        <th class="py-4 px-6">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($this->destinations as $dest)
                        <tr wire:key="admin-dest-{{ $dest->id }}" class="hover:bg-slate-50/50 transition">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $dest->image_url }}" alt="{{ $dest->nama }}"
                                         class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                    <div>
                                        <a href="{{ route('destinasi.show', $dest) }}" target="_blank"
                                           class="font-bold text-slate-900 hover:text-emerald-700 transition">
                                            {{ $dest->nama }}
                                        </a>
                                        <p class="text-xs text-slate-400 mt-0.5">📍 {{ $dest->lokasi }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold {{ $dest->wilayah === 'domestik' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">
                                        {{ $dest->wilayah === 'domestik' ? '🇮🇩 Domestik' : '✈️ Internasional' }}
                                    </span>
                                    <span class="text-xs text-slate-500 capitalize">🏷️ {{ $dest->kategori }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-6 font-semibold text-slate-700">
                                {{ $dest->estimasi_biaya ? (is_numeric($dest->estimasi_biaya) ? 'Rp ' . number_format((float) $dest->estimasi_biaya, 0, ',', '.') : $dest->estimasi_biaya) : '-' }}
                                <span class="block text-[11px] text-slate-400 font-normal">⏱️ {{ $dest->rekomendasi_durasi ?? '-' }}</span>
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-flex items-center gap-1 font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-lg text-xs">
                                    ⭐ {{ number_format($dest->rating, 1) }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <button type="button" wire:click="togglePopular({{ $dest->id }})"
                                        title="Klik untuk mengubah status populer"
                                        class="cursor-pointer transition">
                                    @if($dest->is_popular)
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 hover:bg-amber-200">
                                            🔥 Populer
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 hover:bg-slate-200">
                                            Standar
                                        </span>
                                    @endif
                                </button>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.destinations.edit', $dest) }}"
                                       aria-label="Edit {{ $dest->nama }}"
                                       class="p-2 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition" title="Edit">
                                        ✏️
                                    </a>
                                    <button type="button"
                                            wire:click="deleteDestination({{ $dest->id }})"
                                            wire:confirm="Apakah Anda yakin ingin menghapus destinasi {{ $dest->nama }}?"
                                            aria-label="Hapus {{ $dest->nama }}"
                                            class="p-2 text-slate-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus">
                                        🗑️
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                @if($search !== '' || $wilayah !== '')
                                    <p class="mb-3">Tidak ada destinasi yang sesuai dengan filter pencarian.</p>
                                    <button type="button" wire:click="resetFilters"
                                            class="inline-block px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold text-xs hover:bg-emerald-100 transition cursor-pointer">
                                        Reset Filter
                                    </button>
                                @else
                                    Belum ada data destinasi. Klik "+ Tambah Destinasi" untuk menambahkan.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->destinations->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $this->destinations->links() }}
            </div>
        @endif
    </div>
</div>
