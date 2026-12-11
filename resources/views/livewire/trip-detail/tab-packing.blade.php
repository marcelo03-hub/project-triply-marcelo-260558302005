    <!-- TAB 3: PACKING CHECKLIST -->
    <div id="tabContent-packing" class="tab-content space-y-8 {{ $activeTab === 'packing' ? '' : 'hidden' }}">
        <!-- Progress Bar Card -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                        <span>🧳</span> Persiapan Barang Bawaan (Packing)
                    </h2>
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

        <!-- Add Packing Item Form (Livewire) -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-blue-100 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>➕</span> Tambah Barang ke Checklist
            </h2>
            <form wire:submit="addPackingItem">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label for="addPackNama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nama Barang <span class="text-red-500">*</span>
                        </label>
                        <input id="addPackNama" type="text" wire:model="packNamaBarang" required placeholder="Contoh: Paspor / KTP, Sunblock, Charger HP..."
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="packingKategoriInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="packingKategoriInput" wire:model="packKategori" list="packingCategoryList" required
                               placeholder="Pilih atau ketik kategori..."
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                        <datalist id="packingCategoryList">
                            @foreach($allPackingCats as $pCat)
                                <option value="{{ $pCat }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label for="addPackJumlah" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Jumlah
                        </label>
                        <div class="flex gap-2">
                            <input id="addPackJumlah" type="number" wire:model="packJumlah" min="1" max="99"
                                   class="w-20 border border-slate-200 rounded-2xl px-3 py-2.5 text-xs text-center font-bold focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" wire:loading.attr="disabled" wire:target="addPackingItem"
                                    class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2.5 px-3 rounded-2xl text-xs transition shadow-xs cursor-pointer disabled:opacity-70">
                                <span wire:loading.remove wire:target="addPackingItem">+ Simpan</span>
                                <span wire:loading wire:target="addPackingItem">...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Packing Items Grouped by Category -->
        <div class="space-y-6">
            @php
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
                    <h3 class="text-base font-bold text-slate-800">Daftar Bawaan Masih Kosong</h3>
                    <p class="text-slate-400 text-xs mt-1">Tambahkan barang-barang penting menggunakan form di atas agar tidak ada yang tertinggal.</p>
                </div>
            @else
                <div class="grid md:grid-cols-2 gap-6">
                    @foreach($allPackingCats as $cat)
                        @php
                            $itemsInCat = $packingByCategory->get($cat, collect());
                        @endphp
                        @if($itemsInCat->isNotEmpty())
                            <div wire:key="pack-cat-{{ $cat }}" class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                                    <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                                        <span>{{ $catBadgeIcons[$cat] ?? '🏷️' }}</span>
                                        <span>{{ $cat }}</span>
                                    </h3>
                                    <span class="text-xs text-slate-400 font-semibold">
                                        {{ $itemsInCat->where('is_packed', true)->count() }}/{{ $itemsInCat->count() }} Siap
                                    </span>
                                </div>

                                <div class="space-y-2.5">
                                    @foreach($itemsInCat as $item)
                                        <div wire:key="packing-item-{{ $item->id }}" class="p-3 rounded-2xl border {{ $item->is_packed ? 'bg-emerald-50/40 border-emerald-100 text-slate-400' : 'bg-slate-50 border-slate-100' }} flex items-center justify-between gap-3 transition">
                                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                                <button type="button" wire:click="togglePackingItem({{ $item->id }})"
                                                        aria-label="{{ $item->is_packed ? 'Tandai belum siap: ' . $item->nama_barang : 'Tandai siap: ' . $item->nama_barang }}"
                                                        class="w-5 h-5 rounded-md border flex items-center justify-center transition cursor-pointer {{ $item->is_packed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 hover:border-emerald-500 bg-white' }}">
                                                    @if($item->is_packed) ✓ @endif
                                                </button>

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
                                                        wire:click="openEditPacking({{ $item->id }})"
                                                        class="text-slate-400 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition cursor-pointer"
                                                        aria-label="Edit barang {{ $item->nama_barang }}"
                                                        title="Edit barang">
                                                    ✏️
                                                </button>
                                                <button type="button"
                                                        wire:click="deletePackingItem({{ $item->id }})"
                                                        wire:confirm="Hapus barang ini dari daftar?"
                                                        aria-label="Hapus barang {{ $item->nama_barang }}"
                                                        class="text-slate-400 hover:text-red-600 text-xs p-1.5 rounded-lg hover:bg-red-50 transition cursor-pointer"
                                                        title="Hapus">
                                                    ✕
                                                </button>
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
