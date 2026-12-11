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

