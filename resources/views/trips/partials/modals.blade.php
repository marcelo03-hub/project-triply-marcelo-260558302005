<!-- MODAL 1: EDIT ITINERARY -->
<div id="editItineraryModal" role="dialog" aria-modal="true" aria-labelledby="editItineraryTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h2 id="editItineraryTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Kegiatan Itinerary</h2>
            <button type="button" data-close-modal="editItineraryModal" aria-label="Tutup modal edit itinerary"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editItineraryForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div id="editItnRangeNotice" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium">
                Hari sebelumnya melebihi durasi trip ({{ $durationDays }} hari). Silakan pilih hari yang sesuai di bawah ini.
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="editItnHari" class="block text-xs font-bold text-slate-600 mb-1">Hari Ke</label>
                    <select id="editItnHari" name="hari_ke" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        @for($d = 1; $d <= max($durationDays, 1); $d++)
                            <option value="{{ $d }}">Hari ke-{{ $d }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="editItnWaktu" class="block text-xs font-bold text-slate-600 mb-1">Waktu</label>
                    <input type="text" id="editItnWaktu" name="waktu" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnStatus" class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                    <select id="editItnStatus" name="status" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="pending">Pending</option>
                        <option value="completed">Selesai</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="editItnKegiatan" class="block text-xs font-bold text-slate-600 mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                <input type="text" id="editItnKegiatan" name="kegiatan" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editItnLokasi" class="block text-xs font-bold text-slate-600 mb-1">Lokasi</label>
                    <input type="text" id="editItnLokasi" name="lokasi" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnBiaya" class="block text-xs font-bold text-slate-600 mb-1">Estimasi Biaya (Rp)</label>
                    <input type="number" id="editItnBiaya" name="estimasi_biaya" min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editItnLat" class="block text-xs font-bold text-slate-600 mb-1">Latitude (Opsional)</label>
                    <input type="number" step="any" id="editItnLat" name="latitude" placeholder="-8.8291" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editItnLng" class="block text-xs font-bold text-slate-600 mb-1">Longitude (Opsional)</label>
                    <input type="number" step="any" id="editItnLng" name="longitude" placeholder="115.0849" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
            </div>
            <div>
                <label for="editItnCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                <textarea id="editItnCatatan" name="catatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editItineraryModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: EDIT EXPENSE -->
<div id="editExpenseModal" role="dialog" aria-modal="true" aria-labelledby="editExpenseTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h2 id="editExpenseTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Pengeluaran</h2>
            <button type="button" data-close-modal="editExpenseModal" aria-label="Tutup modal edit pengeluaran"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editExpenseForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="editExpJudul" class="block text-xs font-bold text-slate-600 mb-1">Judul Pengeluaran <span class="text-red-500">*</span></label>
                <input type="text" id="editExpJudul" name="judul" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="editExpNominal" class="block text-xs font-bold text-slate-600 mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" id="editExpNominal" name="nominal" required min="0" step="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div>
                    <label for="editExpKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                    <select id="editExpKategori" name="kategori" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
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
                <input type="date" id="editExpTanggal" name="tanggal" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editExpCatatan" class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
                <textarea id="editExpCatatan" name="catatan" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editExpenseModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: EDIT PACKING ITEM -->
<div id="editPackingModal" role="dialog" aria-modal="true" aria-labelledby="editPackingTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <h2 id="editPackingTitle" class="text-lg font-extrabold text-slate-900">✏️ Edit Barang Bawaan</h2>
            <button type="button" data-close-modal="editPackingModal" aria-label="Tutup modal edit barang"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-bold">✕</button>
        </div>
        <form id="editPackingForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="editPackNama" class="block text-xs font-bold text-slate-600 mb-1">Nama Barang <span class="text-red-500">*</span></label>
                <input type="text" id="editPackNama" name="nama_barang" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editPackKategori" class="block text-xs font-bold text-slate-600 mb-1">Kategori <span class="text-red-500">*</span></label>
                <input type="text" id="editPackKategori" name="kategori" list="packingCategoryList" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label for="editPackJumlah" class="block text-xs font-bold text-slate-600 mb-1">Jumlah <span class="text-red-500">*</span></label>
                <input type="number" id="editPackJumlah" name="jumlah" required min="1" max="99" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-modal="editPackingModal" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
