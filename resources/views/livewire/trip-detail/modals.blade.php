<!-- MODAL 1: EDIT ITINERARY (Livewire) -->
@if($editingItineraryId !== null)
    <div id="editItineraryModal" role="dialog" aria-modal="true" aria-labelledby="editItineraryTitle"
         wire:keydown.escape.window="closeEditItinerary"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <h3 id="editItineraryTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Kegiatan Itinerary</h3>
                <button type="button" wire:click="closeEditItinerary" aria-label="Tutup modal edit itinerary"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold cursor-pointer">✕</button>
            </div>
            <form wire:submit="updateItinerary" class="space-y-4">
                @if($editItnWasOutOfRange)
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                        Hari sebelumnya melebihi durasi trip ({{ $durationDays }} hari). Silakan pilih hari yang sesuai di bawah ini.
                    </div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="editItnHari" class="block text-xs font-bold text-slate-600 mb-1">Hari Ke</label>
                        <select id="editItnHari" wire:model="editItnHariKe" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                            @for($d = 1; $d <= max($durationDays, 1); $d++)
                                <option value="{{ $d }}">Hari ke-{{ $d }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="editItnWaktu" class="block text-xs font-bold text-slate-600 mb-1">Waktu</label>
                        <input type="text" id="editItnWaktu" wire:model="editItnWaktu" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label for="editItnStatus" class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                        <select id="editItnStatus" wire:model="editItnStatus" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                            <option value="pending">Pending</option>
                            <option value="completed">Selesai</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="editItnKegiatan" class="block text-xs font-bold text-slate-600 mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                    <input type="text" id="editItnKegiatan" wire:model="editItnKegiatan" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="editItnLokasi" class="block text-xs font-bold text-slate-600 mb-1">Lokasi</label>
                        <input type="text" id="editItnLokasi" wire:model="editItnLokasi" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label for="editItnBiaya" class="block text-xs font-bold text-slate-600 mb-1">Estimasi Biaya (Rp)</label>
                        <input type="number" id="editItnBiaya" wire:model="editItnEstimasiBiaya" min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="editItnLat" class="block text-xs font-bold text-slate-600 mb-1">Latitude (Opsional)</label>
                        <input type="number" step="any" id="editItnLat" wire:model="editItnLatitude" placeholder="-8.8291" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label for="editItnLng" class="block text-xs font-bold text-slate-600 mb-1">Longitude (Opsional)</label>
                        <input type="number" step="any" id="editItnLng" wire:model="editItnLongitude" placeholder="115.0849" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                </div>
                <div>
                    <label for="editItnCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                    <textarea id="editItnCatatan" wire:model="editItnCatatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="closeEditItinerary" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- MODAL 2: EDIT EXPENSE (Livewire) -->
@if($editingExpenseId !== null)
    <div id="editExpenseModal" role="dialog" aria-modal="true" aria-labelledby="editExpenseTitle"
         wire:keydown.escape.window="closeEditExpense"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <h3 id="editExpenseTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Pengeluaran</h3>
                <button type="button" wire:click="closeEditExpense" aria-label="Tutup modal edit pengeluaran"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold cursor-pointer">✕</button>
            </div>
            <form wire:submit="updateExpense" class="space-y-4">
                <div>
                    <label for="editExpJudul" class="block text-xs font-bold text-slate-600 mb-1">Judul Pengeluaran <span class="text-red-500">*</span></label>
                    <input type="text" id="editExpJudul" wire:model="editExpJudul" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="editExpNominal" class="block text-xs font-bold text-slate-600 mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" id="editExpNominal" wire:model="editExpNominal" required min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label for="editExpKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                        <select id="editExpKategori" wire:model="editExpKategori" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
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
                    <input type="date" id="editExpTanggal" wire:model="editExpTanggal" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editExpCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                    <textarea id="editExpCatatan" wire:model="editExpCatatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="closeEditExpense" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- MODAL 3: EDIT PACKING ITEM (Livewire) -->
@if($editingPackingId !== null)
    <div id="editPackingModal" role="dialog" aria-modal="true" aria-labelledby="editPackingTitle"
         wire:keydown.escape.window="closeEditPacking"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <h3 id="editPackingTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Barang Bawaan</h3>
                <button type="button" wire:click="closeEditPacking" aria-label="Tutup modal edit barang"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold cursor-pointer">✕</button>
            </div>
            <form wire:submit="updatePackingItem" class="space-y-4">
                <div>
                    <label for="editPackNama" class="block text-xs font-bold text-slate-600 mb-1">Nama Barang <span class="text-red-500">*</span></label>
                    <input type="text" id="editPackNama" wire:model="editPackNamaBarang" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editPackKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                    <input type="text" id="editPackKategori" wire:model="editPackKategori" list="packingCategoryList" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editPackJumlah" class="block text-xs font-bold text-slate-600 mb-1">Jumlah <span class="text-red-500">*</span></label>
                    <input type="number" id="editPackJumlah" wire:model="editPackJumlah" required min="1" max="99" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="closeEditPacking" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endif
