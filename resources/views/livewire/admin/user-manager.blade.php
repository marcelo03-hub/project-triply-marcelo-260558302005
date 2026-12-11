<div class="max-w-7xl mx-auto px-6 md:px-12 py-10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">
                <span>🛡️ Panel Administrator</span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                Manajemen Pengguna
            </h1>
            <p class="text-slate-500 text-sm mt-1">
                Lihat dan kelola akun pengguna serta hak akses administrator secara real-time.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.destinations.index') }}"
               class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                🏕️ Kelola Destinasi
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

    @if($errorMessage)
        <div class="mb-6 bg-red-50 border border-red-200 text-red-900 px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs" role="alert">
            <div class="flex items-center gap-2.5">
                <span>⚠️</span>
                <span>{{ $errorMessage }}</span>
            </div>
            <button type="button" wire:click="dismissFeedback" aria-label="Tutup notifikasi error" class="text-red-700 hover:text-red-900 font-bold text-lg px-1 cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Pengguna</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $this->stats['total'] }}</p>
            <span class="text-xs text-slate-500">Semua akun terdaftar</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Administrator</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $this->stats['admins'] }}</p>
            <span class="text-xs text-slate-500">Memiliki akses penuh</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Traveler Biasa</span>
            <p class="text-2xl font-extrabold text-blue-700 mt-1">{{ $this->stats['travelers'] }}</p>
            <span class="text-xs text-slate-500">Pengguna reguler</span>
        </div>
    </div>

    <!-- Filter & Search Bar (Livewire) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 mb-6 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="relative w-full md:w-96">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                🔍
            </span>
            <input type="text" wire:model.live.debounce.300ms="search" name="q" value="{{ $search }}" placeholder="Cari nama atau email..."
                   class="w-full pl-10 pr-9 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <span wire:loading wire:target="search,setRole,resetFilters"
                  class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-emerald-600 font-bold">
                ⏳
            </span>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            <span class="text-xs font-bold text-slate-400">Role:</span>
            <button type="button" wire:click="setRole('')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $role === '' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </button>
            <button type="button" wire:click="setRole('admin')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $role === 'admin' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Admin
            </button>
            <button type="button" wire:click="setRole('user')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $role === 'user' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                User Biasa
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto" wire:loading.class="opacity-60" wire:target="search,setRole,resetFilters,gotoPage,nextPage,previousPage">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-4 px-6">Pengguna</th>
                        <th class="py-4 px-6">Email</th>
                        <th class="py-4 px-6">Role</th>
                        <th class="py-4 px-6">Jumlah Trip</th>
                        <th class="py-4 px-6">Terdaftar Sejak</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($this->users as $user)
                        <tr wire:key="admin-user-{{ $user->id }}" class="hover:bg-slate-50/50 transition">
                            <td class="py-4 px-6 font-bold text-slate-900">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" loading="lazy"
                                         class="w-8 h-8 rounded-full object-cover border border-emerald-200 bg-emerald-50 shrink-0">
                                    <div>
                                        <span>{{ $user->name }}</span>
                                        @if(auth()->id() === $user->id)
                                            <span class="ml-1 text-[11px] text-emerald-600 font-semibold">(Anda)</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-slate-600 font-mono text-xs">
                                {{ $user->email }}
                            </td>
                            <td class="py-4 px-6">
                                @if($user->is_admin)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800">
                                        👑 Admin
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                        👤 Traveler
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 font-semibold text-slate-700">
                                {{ $user->trips_count }} Rencana
                            </td>
                            <td class="py-4 px-6 text-slate-500 text-xs">
                                {{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}
                            </td>
                            <td class="py-4 px-6 text-right">
                                @if(auth()->id() !== $user->id)
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                wire:click="toggleAdmin({{ $user->id }})"
                                                class="text-xs font-semibold px-3 py-1.5 rounded-lg border transition cursor-pointer {{ $user->is_admin ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-purple-200 text-purple-700 hover:bg-purple-50' }}">
                                            {{ $user->is_admin ? 'Jadikan User' : 'Jadikan Admin' }}
                                        </button>

                                        <button type="button"
                                                wire:click="deleteUser({{ $user->id }})"
                                                wire:confirm="Apakah Anda yakin ingin menghapus akun {{ $user->name }}?"
                                                aria-label="Hapus akun {{ $user->name }}"
                                                class="p-1.5 text-slate-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Hapus Akun">
                                            🗑️
                                        </button>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Akun aktif saat ini</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <p class="mb-3">Tidak ada akun pengguna yang sesuai dengan filter.</p>
                                @if($search !== '' || $role !== '')
                                    <button type="button" wire:click="resetFilters"
                                            class="inline-block px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 font-bold text-xs hover:bg-emerald-100 transition cursor-pointer">
                                        Reset Filter
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->users->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $this->users->links() }}
            </div>
        @endif
    </div>
</div>
