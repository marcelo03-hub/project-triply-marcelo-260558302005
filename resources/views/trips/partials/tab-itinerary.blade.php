    <!-- TAB 1: ITINERARY -->
    <div id="tabContent-itinerary" class="tab-content">
        <div class="grid lg:grid-cols-12 gap-8">
            <!-- Itinerary List & Activity Manager (7 cols) -->
            <div class="lg:col-span-7 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <span>🗓️</span> Susunan Itinerary Kegiatan
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Susun jadwal berdasarkan hari, waktu, lokasi & estimasi biaya</p>
                    </div>
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">
                        {{ $trip->itineraries->count() }} Kegiatan
                    </span>
                </div>

                <!-- Form Tambah Kegiatan Cepat -->
                <div class="bg-white p-5 rounded-3xl border border-emerald-100 shadow-xs">
                    <h3 class="font-bold text-sm text-slate-900 mb-3 flex items-center gap-1.5">
                        <span class="text-emerald-700 font-extrabold">+</span> Tambah Kegiatan ke Itinerary
                    </h3>
                    <form action="{{ route('trips.itineraries.store', $trip) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <div>
                                <label for="addItnHari" class="block text-[11px] font-bold text-slate-500 mb-1">Hari Ke</label>
                                <select id="addItnHari" name="hari_ke" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                    @for($d = 1; $d <= max($durationDays, 1); $d++)
                                        <option value="{{ $d }}">Hari ke-{{ $d }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="addItnWaktu" class="block text-[11px] font-bold text-slate-500 mb-1">Waktu</label>
                                <input id="addItnWaktu" type="text" name="waktu" placeholder="09:00 / Pagi"
                                       class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="addItnBiaya" class="block text-[11px] font-bold text-slate-500 mb-1">Estimasi Biaya (Rp)</label>
                                <input id="addItnBiaya" type="number" name="estimasi_biaya" placeholder="50000" min="0" step="1"
                                       class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label for="addItnKegiatan" class="block text-[11px] font-bold text-slate-500 mb-1">Nama Kegiatan <span class="text-red-500">*</span></label>
                                <input id="addItnKegiatan" type="text" name="kegiatan" required placeholder="Contoh: Snorkeling di Gili Trawangan"
                                       class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="addItnLokasi" class="block text-[11px] font-bold text-slate-500 mb-1">Lokasi Tempat</label>
                                <input id="addItnLokasi" type="text" name="lokasi" placeholder="Contoh: Dermaga Utama Gili"
                                       class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </div>

                        <details class="rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs">
                            <summary class="cursor-pointer font-semibold text-slate-600 select-none">
                                📍 Koordinat Peta Spesifik (Opsional)
                            </summary>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2.5">
                                <div>
                                    <label for="addItnLat" class="block text-[11px] font-bold text-slate-500 mb-1">Latitude (-90 s/d 90)</label>
                                    <input id="addItnLat" type="number" step="any" name="latitude" placeholder="Contoh: -8.8291"
                                           class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                </div>
                                <div>
                                    <label for="addItnLng" class="block text-[11px] font-bold text-slate-500 mb-1">Longitude (-180 s/d 180)</label>
                                    <input id="addItnLng" type="number" step="any" name="longitude" placeholder="Contoh: 115.0849"
                                           class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500">
                                </div>
                            </div>
                        </details>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 pt-1">
                            <input type="text" name="catatan" placeholder="Catatan kecil / tips tambahan (opsional)..."
                                   class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500">
                            <button type="submit" 
                                    class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-4 py-2 rounded-xl text-xs transition shadow-xs shrink-0">
                                + Simpan Jadwal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Grouped Itineraries by Day -->
                <div class="space-y-4">
                    @for($day = 1; $day <= max($durationDays, 1); $day++)
                        @php
                            $currentDate = \Carbon\Carbon::parse($trip->tanggal_mulai)->addDays($day - 1);
                            $dayItems = $itinerariesByDay->get($day, collect());
                        @endphp
                        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                                        H{{ $day }}
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-slate-900 text-sm">
                                            Hari ke-{{ $day }}
                                        </h3>
                                        <span class="text-[11px] text-slate-400">
                                            {{ $currentDate->format('l, d M Y') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-500 font-medium">
                                    {{ $dayItems->count() }} Kegiatan
                                </span>
                            </div>

                            @if($dayItems->isEmpty())
                                <p class="text-xs text-slate-400 italic py-2">
                                    Belum ada agenda kegiatan untuk hari ke-{{ $day }}. Tambahkan kegiatan di form atas.
                                </p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach($dayItems as $item)
                                        <div class="p-3 rounded-2xl border {{ $item->status === 'completed' ? 'bg-slate-50/70 border-slate-200 text-slate-400' : 'bg-white border-slate-100 shadow-2xs' }} flex items-start justify-between gap-3 transition">
                                            <div class="flex items-start gap-2.5 flex-1 min-w-0">
                                                <!-- Toggle Status -->
                                                <form action="{{ route('trips.itineraries.toggle', [$trip, $item]) }}" method="POST" class="pt-0.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            aria-label="{{ $item->status === 'completed' ? 'Tandai belum selesai: ' . $item->kegiatan : 'Tandai selesai: ' . $item->kegiatan }}"
                                                            class="w-5 h-5 rounded-md border flex items-center justify-center transition {{ $item->status === 'completed' ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 hover:border-emerald-500 bg-white' }}"
                                                            title="Tandai selesai">
                                                        @if($item->status === 'completed')
                                                            ✓
                                                        @endif
                                                    </button>
                                                </form>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if($item->waktu)
                                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                                                ⏰ {{ $item->waktu }}
                                                            </span>
                                                        @endif
                                                        <span class="font-bold text-sm {{ $item->status === 'completed' ? 'line-through text-slate-400' : 'text-slate-800' }}">
                                                            {{ $item->kegiatan }}
                                                        </span>
                                                    </div>

                                                    @if($item->lokasi)
                                                        <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                                                            <span>📍</span> <span>{{ $item->lokasi }}</span>
                                                        </p>
                                                    @endif

                                                    @if($item->catatan)
                                                        <p class="text-xs text-slate-400 italic mt-0.5">
                                                            💬 {{ $item->catatan }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($item->estimasi_biaya > 0)
                                                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                                                        Rp {{ number_format($item->estimasi_biaya, 0, ',', '.') }}
                                                    </span>
                                                @endif

                                                <button type="button"
                                                        class="edit-itinerary-btn text-slate-400 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                        aria-label="Edit kegiatan {{ $item->kegiatan }}"
                                                        title="Edit kegiatan"
                                                        data-action="{{ route('trips.itineraries.update', [$trip, $item]) }}"
                                                        data-hari="{{ $item->hari_ke }}"
                                                        data-waktu="{{ $item->waktu }}"
                                                        data-kegiatan="{{ $item->kegiatan }}"
                                                        data-lokasi="{{ $item->lokasi }}"
                                                        data-biaya="{{ (float) $item->estimasi_biaya }}"
                                                        data-catatan="{{ $item->catatan }}"
                                                        data-lat="{{ $item->latitude }}"
                                                        data-lng="{{ $item->longitude }}"
                                                        data-status="{{ $item->status }}">
                                                    ✏️
                                                </button>

                                                <form action="{{ route('trips.itineraries.destroy', [$trip, $item]) }}" method="POST"
                                                      data-confirm="Hapus kegiatan ini dari jadwal?" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus kegiatan {{ $item->kegiatan }}" class="text-slate-400 hover:text-red-600 text-xs p-1.5 rounded-lg hover:bg-red-50 transition" title="Hapus">
                                                        ✕
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endfor

                    @if(isset($outOfRangeItineraries) && $outOfRangeItineraries->isNotEmpty())
                        <div class="bg-amber-50 p-5 rounded-3xl border border-amber-200 shadow-xs space-y-4">
                            <div>
                                <h3 class="font-bold text-amber-900 text-sm flex items-center gap-1.5">
                                    <span>⚠️</span> Jadwal di Luar Durasi Trip ({{ $durationDays }} Hari)
                                </h3>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Kegiatan berikut memiliki nomor hari melebihi tanggal akhir perjalanan. Silakan edit untuk memindahkannya ke hari yang sesuai atau hapus jika tidak diperlukan.
                                </p>
                            </div>
                            @foreach($outOfRangeItineraries as $dayNum => $dayItems)
                                <div class="bg-white p-4 rounded-2xl border border-amber-100 space-y-2.5">
                                    <p class="text-xs font-extrabold text-amber-800">Hari ke-{{ $dayNum }} ({{ $dayItems->count() }} Kegiatan)</p>
                                    @foreach($dayItems as $item)
                                        <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 flex items-start justify-between gap-3">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if($item->waktu)
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700">⏰ {{ $item->waktu }}</span>
                                                    @endif
                                                    <span class="font-bold text-xs text-slate-800">{{ $item->kegiatan }}</span>
                                                </div>
                                                @if($item->lokasi)
                                                    <p class="text-[11px] text-slate-500 mt-1">📍 {{ $item->lokasi }}</p>
                                                @endif
                                                @if($item->catatan)
                                                    <p class="text-[11px] text-slate-400 italic mt-0.5">💬 {{ $item->catatan }}</p>
                                                @endif
                                                @if($item->estimasi_biaya > 0)
                                                    <span class="inline-block mt-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                                        Rp {{ number_format($item->estimasi_biaya, 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button"
                                                        class="edit-itinerary-btn text-slate-500 hover:text-emerald-700 text-xs p-1.5 rounded-lg hover:bg-emerald-50 transition"
                                                        aria-label="Edit kegiatan {{ $item->kegiatan }}"
                                                        data-action="{{ route('trips.itineraries.update', [$trip, $item]) }}"
                                                        data-hari="{{ $item->hari_ke }}"
                                                        data-waktu="{{ $item->waktu }}"
                                                        data-kegiatan="{{ $item->kegiatan }}"
                                                        data-lokasi="{{ $item->lokasi }}"
                                                        data-biaya="{{ (float) $item->estimasi_biaya }}"
                                                        data-catatan="{{ $item->catatan }}"
                                                        data-lat="{{ $item->latitude }}"
                                                        data-lng="{{ $item->longitude }}"
                                                        data-status="{{ $item->status }}">
                                                    ✏️
                                                </button>
                                                <form action="{{ route('trips.itineraries.destroy', [$trip, $item]) }}" method="POST"
                                                      data-confirm="Hapus kegiatan ini dari jadwal?" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus kegiatan {{ $item->kegiatan }}" class="text-slate-400 hover:text-red-600 text-xs p-1.5">✕</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Cost Estimation & Allocation (5 cols) -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Cost Comparison Box -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                            <span>💰</span> Estimasi & Realisasi Biaya
                        </h3>
                        <a href="{{ route('anggaran') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Kalkulator ↗
                        </a>
                    </div>

                    <div class="space-y-3">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Target Anggaran Trip</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format($trip->anggaran, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Estimasi Kegiatan Terjadwal</span>
                            <span class="font-bold text-sky-700">Rp {{ number_format($totalItineraryCost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Pengeluaran Aktual Tercatat</span>
                            <span class="font-bold text-orange-600">Rp {{ number_format($totalActualExpense, 0, ',', '.') }}</span>
                        </div>

                        @php
                            $sisaAktual = (float) $trip->anggaran - $totalActualExpense;
                            $percentUsed = $trip->anggaran > 0 ? min(100, round(($totalActualExpense / $trip->anggaran) * 100)) : 0;
                        @endphp

                        <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden mt-1">
                            <div class="h-2.5 rounded-full {{ $sisaAktual < 0 ? 'bg-red-500' : 'bg-emerald-600' }}" style="width: {{ $percentUsed }}%"></div>
                        </div>

                        <div class="flex justify-between items-center text-xs pt-1">
                            <span class="font-bold {{ $sisaAktual < 0 ? 'text-red-600' : 'text-slate-700' }}">
                                {{ $sisaAktual < 0 ? 'Overbudget Aktual:' : 'Sisa Anggaran Aktual:' }}
                            </span>
                            <span class="font-extrabold text-sm {{ $sisaAktual < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                Rp {{ number_format(abs($sisaAktual), 0, ',', '.') }}
                            </span>
                        </div>

                        <button type="button" data-tab="expenses"
                                class="w-full mt-2 py-2 px-3 rounded-xl bg-slate-50 hover:bg-emerald-50 text-emerald-700 border border-slate-200 hover:border-emerald-200 text-xs font-bold transition cursor-pointer">
                            Kelola Pengeluaran Aktual ({{ $expenses->count() }}) →
                        </button>
                    </div>
                </div>

                <!-- Smart Budget Breakdown -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                        <span>📊</span> Rekomendasi Alokasi Dana
                    </h3>

                    <div class="space-y-3">
                        @foreach($budgetBreakdown as $key => $item)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                        <span>{{ $item['icon'] }}</span>
                                        <span>{{ $item['name'] }}</span>
                                    </span>
                                    <span class="font-extrabold text-slate-900">
                                        Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                        <span class="text-slate-400 font-normal">({{ $item['percentage'] }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $item['percentage'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-slate-100 text-xs text-slate-400 leading-relaxed">
                        💡 Rekomendasi pembagian alokasi dana disusun berdasarkan rata-rata biaya standar akomodasi, konsumsi, tiket & transportasi.
                    </div>
                </div>

                <!-- AI Travel Assistant Widget Box -->
                <div class="bg-linear-to-br from-emerald-600 to-teal-800 text-white p-6 rounded-3xl shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-2xl">✨</span>
                        <h3 class="font-extrabold text-base">Asisten AI Triply</h3>
                    </div>
                    <p class="text-xs text-emerald-100 leading-relaxed mb-4">
                        Butuh ide tambahan itinerary atau rekomendasi tempat hidden-gem di {{ $trip->destinasi }}?
                    </p>
                    <a href="{{ route('ai.index', ['trip_id' => $trip->id]) }}" 
                       class="inline-flex items-center justify-center gap-2 w-full bg-white text-emerald-800 font-bold py-2.5 px-4 rounded-xl text-xs hover:bg-emerald-50 shadow-xs transition">
                        <span>Konsultasi Itinerary dengan AI →</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

