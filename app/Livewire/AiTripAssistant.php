<?php

namespace App\Livewire;

use App\Models\Itinerary;
use App\Models\Trip;
use App\Services\AiItineraryService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AiTripAssistant extends Component
{
    public string $destinasi = 'Bali';

    public string $tanggal_mulai = '';

    public int $durasi_hari = 3;

    public int $jumlah_orang = 2;

    public string $tipe_liburan = 'santai';

    public string $anggaran = '';

    /** @var array<string, mixed>|null */
    public ?array $plan = null;

    public bool $wasRestoredDraft = false;

    public ?string $errorMessage = null;

    /**
     * @param  array<string, mixed>|null  $restoredDraft
     */
    public function mount(?Trip $selectedTrip = null, ?array $restoredDraft = null, string $initialDestinasi = ''): void
    {
        $this->tanggal_mulai = Carbon::now()->addDays(7)->format('Y-m-d');

        if (! empty($restoredDraft)) {
            $this->destinasi = (string) ($restoredDraft['destinasi'] ?? 'Bali');
            $this->tanggal_mulai = (string) ($restoredDraft['tanggal_mulai'] ?? $this->tanggal_mulai);
            $this->durasi_hari = max(1, min(14, (int) ($restoredDraft['durasi_hari'] ?? 3)));
            $this->jumlah_orang = max(1, min(50, (int) ($restoredDraft['jumlah_orang'] ?? 2)));
            $this->tipe_liburan = (string) ($restoredDraft['tipe_key'] ?? 'santai');
            $this->anggaran = isset($restoredDraft['rekomendasi_total_anggaran'])
                ? (string) (int) $restoredDraft['rekomendasi_total_anggaran']
                : '';
            $this->plan = $restoredDraft;
            $this->wasRestoredDraft = true;

            return;
        }

        if ($selectedTrip) {
            $this->destinasi = $selectedTrip->destinasi;
            $this->anggaran = (string) (int) $selectedTrip->anggaran;

            return;
        }

        if (trim($initialDestinasi) !== '') {
            $this->destinasi = trim($initialDestinasi);
        }
    }

    public function selectDestination(string $destinasi): void
    {
        $this->destinasi = $destinasi;
    }

    public function dismissError(): void
    {
        $this->errorMessage = null;
    }

    public function generate(AiItineraryService $itineraryService): void
    {
        $this->errorMessage = null;

        $validated = $this->validate([
            'destinasi' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date'],
            'durasi_hari' => ['required', 'integer', 'min:1', 'max:14'],
            'jumlah_orang' => ['required', 'integer', 'min:1', 'max:50'],
            'tipe_liburan' => ['required', 'string', 'in:santai,petualang,keluarga,hemat,mewah,kuliner'],
            'anggaran' => ['nullable', 'numeric', 'min:0'],
        ]);

        $destinasi = trim($validated['destinasi']);
        $durasi = (int) $validated['durasi_hari'];
        $jumlahOrang = (int) $validated['jumlah_orang'];
        $tipe = $validated['tipe_liburan'];
        $anggaran = ($validated['anggaran'] !== null && $validated['anggaran'] !== '')
            ? (float) $validated['anggaran']
            : null;

        $tanggalMulai = ! empty($validated['tanggal_mulai'])
            ? $validated['tanggal_mulai']
            : Carbon::now()->addDays(7)->format('Y-m-d');
        $tanggalSelesai = Carbon::parse($tanggalMulai)->addDays($durasi - 1)->format('Y-m-d');

        $plan = $itineraryService->buildSmartItinerary(
            $destinasi,
            $durasi,
            $tipe,
            $anggaran,
            $jumlahOrang,
            $tanggalMulai,
            $tanggalSelesai
        );
        $plan['tipe_key'] = $tipe;

        $this->plan = $plan;
        $this->wasRestoredDraft = false;

        $this->dispatch('ai-plan-updated', plan: $plan);
    }

    public function savePlan(): mixed
    {
        if (empty($this->plan) || empty($this->plan['days'])) {
            $this->errorMessage = 'Generate itinerary terlebih dahulu sebelum menyimpan.';

            return null;
        }

        $plan = $this->plan;
        $namaPerjalanan = (string) ($plan['nama_perjalanan'] ?? 'Liburan ke '.$plan['destinasi'].' ('.($plan['tipe_liburan'] ?? 'AI').')');
        $tipsList = is_array($plan['tips'] ?? null) ? $plan['tips'] : [];
        $catatan = (string) ($plan['catatan'] ?? (($plan['ringkasan_ai'] ?? '')."\n\nTips:\n- ".implode("\n- ", $tipsList)));

        if (! Auth::check()) {
            $draftPlan = array_merge($plan, [
                'nama_perjalanan' => $namaPerjalanan,
                'catatan' => $catatan,
            ]);

            session([
                'ai_trip_draft' => $draftPlan,
                'url.intended' => route('ai.index'),
            ]);

            session()->flash('success', 'Silakan masuk ke akun Anda. Draft itinerary AI Anda akan otomatis dipulihkan!');

            return $this->redirectRoute('login');
        }

        $trip = DB::transaction(function () use ($plan, $namaPerjalanan, $catatan): Trip {
            $start = Carbon::parse((string) $plan['tanggal_mulai']);
            $end = Carbon::parse((string) $plan['tanggal_selesai']);
            $today = Carbon::today();

            if ($today->lt($start)) {
                $status = 'planned';
            } elseif ($today->gt($end)) {
                $status = 'completed';
            } else {
                $status = 'ongoing';
            }

            $trip = Trip::create([
                'user_id' => Auth::id(),
                'nama_perjalanan' => mb_substr($namaPerjalanan, 0, 255),
                'destinasi' => mb_substr((string) $plan['destinasi'], 0, 255),
                'tanggal_mulai' => (string) $plan['tanggal_mulai'],
                'tanggal_selesai' => (string) $plan['tanggal_selesai'],
                'anggaran' => max(0, (float) ($plan['rekomendasi_total_anggaran'] ?? 0)),
                'catatan' => mb_substr($catatan, 0, 2000),
                'status' => $status,
            ]);

            foreach ($plan['days'] as $day) {
                $dayNumber = (int) ($day['hari_ke'] ?? 1);

                foreach ($day['activities'] ?? [] as $act) {
                    Itinerary::create([
                        'trip_id' => $trip->id,
                        'hari_ke' => $dayNumber,
                        'waktu' => trim((string) ($act['waktu'] ?? '09:00')) ?: '09:00',
                        'kegiatan' => mb_substr(trim((string) ($act['kegiatan'] ?? 'Kegiatan')), 0, 255),
                        'lokasi' => mb_substr(trim((string) ($act['lokasi'] ?? $plan['destinasi'])), 0, 255),
                        'estimasi_biaya' => max(0, (float) ($act['estimasi_biaya'] ?? 0)),
                        'catatan' => isset($act['catatan']) ? mb_substr(trim((string) $act['catatan']), 0, 1000) : null,
                        'status' => 'pending',
                    ]);
                }
            }

            return $trip;
        });

        session()->forget('ai_trip_draft');
        session()->flash('success', 'Rencana perjalanan AI "'.$trip->nama_perjalanan.'" berhasil disimpan ke Perjalanan Saya!');

        return $this->redirectRoute('trips.show', ['trip' => $trip]);
    }

    public function render(): View
    {
        return view('livewire.ai-trip-assistant');
    }
}
