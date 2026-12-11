    <!-- TAB 2: EXPENSE TRACKER -->
    <div id="tabContent-expenses" class="tab-content hidden space-y-8">
        <!-- Budget vs Actual Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Target Anggaran</span>
                <span class="text-2xl font-extrabold text-slate-800 block mt-1">
                    Rp {{ number_format($trip->anggaran, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">Batas pagu yang direncanakan</span>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Pengeluaran Aktual</span>
                <span class="text-2xl font-extrabold text-emerald-700 block mt-1">
                    Rp {{ number_format($totalActualExpense, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-500 mt-1 block">{{ $expenses->count() }} transaksi tercatat</span>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Status Saldo Anggaran</span>
                @php
                    $expenseDiff = $trip->anggaran - $totalActualExpense;
                    $expenseRatio = $trip->anggaran > 0 ? round(($totalActualExpense / $trip->anggaran) * 100) : 0;
                @endphp
                <span class="text-2xl font-extrabold block mt-1 {{ $expenseDiff < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                    Rp {{ number_format(abs($expenseDiff), 0, ',', '.') }}
                </span>
                <span class="text-xs font-semibold block mt-1 {{ $expenseDiff < 0 ? 'text-red-500' : 'text-slate-500' }}">
                    {{ $expenseDiff < 0 ? '⚠️ Overbudget (' . $expenseRatio . '%)' : '✅ Sisa dana aman (' . $expenseRatio . '% terpakai)' }}
                </span>
            </div>
        </div>

        <!-- Expense Category Breakdown Progress -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>📊</span> Rincian Pengeluaran Berdasarkan Kategori
            </h3>

            @php
                $catIcons = [
                    'transportasi' => '🚗',
                    'akomodasi' => '🏨',
                    'makanan' => '🍜',
                    'tiket wisata' => '🎟️',
                    'tiket' => '🎟️',
                    'belanja' => '🛍️',
                    'lainnya' => '📦',
                ];
                $allCats = [
                    'transportasi' => 'Transportasi',
                    'akomodasi' => 'Akomodasi',
                    'makanan' => 'Makanan',
                    'tiket wisata' => 'Tiket Wisata',
                    'belanja' => 'Belanja',
                    'lainnya' => 'Lainnya',
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($allCats as $key => $catName)
                    @php
                        $catTotal = $expensesByCategory->get($key, 0);
                        if ($key === 'tiket wisata') {
                            $catTotal += $expensesByCategory->get('tiket', 0);
                        }
                        $catPct = $totalActualExpense > 0 ? round(($catTotal / $totalActualExpense) * 100) : 0;
                    @endphp
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                <span>{{ $catIcons[$key] ?? '🏷️' }}</span>
                                <span>{{ $catName }}</span>
                            </span>
                            <span class="font-extrabold text-slate-900">
                                Rp {{ number_format($catTotal, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                            <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $catPct }}%"></div>
                        </div>
                        <span class="text-[11px] text-slate-400 mt-1 block text-right">{{ $catPct }}% dari total belanja</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Add Expense Form -->
        <div class="bg-white p-6 md:p-8 rounded-3xl border border-emerald-100 shadow-xs">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <span>➕</span> Catat Pengeluaran Baru
            </h3>
            <form action="{{ route('trips.expenses.store', $trip) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="addExpJudul" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nama / Judul Pengeluaran <span class="text-red-500">*</span>
                        </label>
                        <input id="addExpJudul" type="text" name="judul" required placeholder="Contoh: Tiket Pesawat Pulang-Pergi"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="addExpNominal" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Nominal (Rp) <span class="text-red-500">*</span>
                        </label>
                        <input id="addExpNominal" type="number" name="nominal" required min="0" step="1" placeholder="Contoh: 750000"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div>
                        <label for="addExpKategori" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <select id="addExpKategori" name="kategori" required class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                            <option value="transportasi">🚗 Transportasi</option>
                            <option value="akomodasi">🏨 Akomodasi</option>
                            <option value="makanan">🍜 Makanan</option>
                            <option value="tiket wisata">🎟️ Tiket Wisata</option>
                            <option value="belanja">🛍️ Belanja</option>
                            <option value="lainnya">📦 Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tanggal Pengeluaran <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="tanggal" required value="{{ date('Y-m-d') }}"
                               class="w-full border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500 font-semibold">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Catatan Tambahan (Opsional)
                        </label>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text" name="catatan" placeholder="Keterangan transaksi, nota, atau tempat pembelian..."
                                   class="flex-1 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" 
                                    class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-6 py-2.5 rounded-2xl text-xs transition shadow-xs whitespace-nowrap">
                                + Simpan Pengeluaran
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Expense History Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span>🧾</span> Riwayat Pengeluaran
                </h3>
                <span class="text-xs font-bold text-slate-500">{{ $expenses->count() }} Data</span>
            </div>

            @if($expenses->isEmpty())
                <div class="p-12 text-center">
                    <p class="text-4xl mb-3">💸</p>
                    <h4 class="text-base font-bold text-slate-800">Belum Ada Pengeluaran yang Dicatat</h4>
                    <p class="text-slate-400 text-xs mt-1">Gunakan form di atas untuk mencatat pengeluaran harian selama perjalanan.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-400 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="p-4 pl-6">Tanggal</th>
                                <th class="p-4">Pengeluaran</th>
                                <th class="p-4">Kategori</th>
                                <th class="p-4">Catatan</th>
                                <th class="p-4 text-right">Nominal</th>
                                <th class="p-4 pr-6 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach($expenses as $exp)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="p-4 pl-6 text-slate-500 whitespace-nowrap">
                                        {{ $exp->tanggal ? \Carbon\Carbon::parse($exp->tanggal)->format('d M Y') : '-' }}
                                    </td>
                                    <td class="p-4 font-bold text-slate-900">
                                        {{ $exp->judul }}
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            <span>{{ $catIcons[$exp->kategori] ?? '🏷️' }}</span>
                                            <span>{{ $exp->kategori }}</span>
                                        </span>
                                    </td>
                                    <td class="p-4 text-slate-500 max-w-xs truncate">
                                        {{ $exp->catatan ?: '-' }}
                                    </td>
                                    <td class="p-4 text-right font-extrabold text-emerald-700 whitespace-nowrap">
                                        Rp {{ number_format($exp->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="p-4 pr-6 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="edit-expense-btn text-slate-400 hover:text-emerald-700 p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                    aria-label="Edit pengeluaran {{ $exp->judul }}"
                                                    title="Edit pengeluaran"
                                                    data-action="{{ route('trips.expenses.update', [$trip, $exp]) }}"
                                                    data-judul="{{ $exp->judul }}"
                                                    data-nominal="{{ (float) $exp->nominal }}"
                                                    data-kategori="{{ strtolower($exp->kategori) }}"
                                                    data-tanggal="{{ $exp->tanggal ? \Carbon\Carbon::parse($exp->tanggal)->format('Y-m-d') : '' }}"
                                                    data-catatan="{{ $exp->catatan }}">
                                                ✏️
                                            </button>
                                            <form action="{{ route('trips.expenses.destroy', [$trip, $exp]) }}" method="POST"
                                                  data-confirm="Hapus catatan pengeluaran ini?" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus pengeluaran {{ $exp->judul }}" class="text-slate-400 hover:text-red-600 p-1.5 rounded-lg hover:bg-red-50 transition" title="Hapus">
                                                    ✕
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200">
                            <tr>
                                <td colspan="4" class="p-4 pl-6 text-right uppercase tracking-wider">Total Pengeluaran Aktual:</td>
                                <td class="p-4 text-right text-emerald-800 text-sm">
                                    Rp {{ number_format($totalActualExpense, 0, ',', '.') }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>

