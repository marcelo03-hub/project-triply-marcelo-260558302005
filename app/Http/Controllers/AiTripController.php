<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Trip;
use App\Services\AiItineraryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AiTripController extends Controller
{
    public function __construct(
        protected AiItineraryService $itineraryService
    ) {}

    /**
     * Show the AI Travel Assistant page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $selectedTrip = null;
        if ($request->filled('trip_id')) {
            if (! Auth::check()) {
                return redirect()->route('login');
            }

            $tripId = $request->input('trip_id');
            $foundTrip = is_numeric($tripId) ? Trip::find((int) $tripId) : null;

            if ($foundTrip) {
                Gate::authorize('view', $foundTrip);
                $selectedTrip = $foundTrip;
            }
        }

        $trips = Auth::check() ? Auth::user()->trips()->latest()->get() : collect();
        $destinations = Destination::orderBy('nama')->get();
        $restoredDraft = Auth::check() ? session('ai_trip_draft') : null;

        return view('ai.index', compact('trips', 'selectedTrip', 'destinations', 'restoredDraft'));
    }

    /**
     * Generate AI recommendation and itinerary schedule.
     */
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destinasi' => 'required|string|max:255',
            'durasi_hari' => 'nullable|integer|min:1|max:14',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'jumlah_orang' => 'nullable|integer|min:1|max:50',
            'tipe_liburan' => 'required|string|in:santai,petualang,keluarga,hemat,mewah,kuliner',
            'anggaran' => 'nullable|numeric|min:0',
        ]);

        $destinasi = trim($validated['destinasi']);
        $tipe = $validated['tipe_liburan'];
        $anggaran = isset($validated['anggaran']) ? (float) $validated['anggaran'] : null;
        $jumlahOrang = isset($validated['jumlah_orang']) ? (int) $validated['jumlah_orang'] : 1;

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalSelesai = $validated['tanggal_selesai'] ?? null;

        if ($tanggalMulai && $tanggalSelesai) {
            $start = Carbon::parse($tanggalMulai);
            $end = Carbon::parse($tanggalSelesai);
            $durasi = max(1, (int) $start->diffInDays($end) + 1);
            if ($durasi > 14) {
                return response()->json([
                    'success' => false,
                    'message' => 'Durasi perjalanan maksimal adalah 14 hari.',
                ], 422);
            }
        } else {
            $durasi = isset($validated['durasi_hari']) ? (int) $validated['durasi_hari'] : 3;
            if (! $tanggalMulai) {
                $tanggalMulai = Carbon::now()->addDays(7)->format('Y-m-d');
            }
            $tanggalSelesai = Carbon::parse($tanggalMulai)->addDays($durasi - 1)->format('Y-m-d');
        }

        $plan = $this->itineraryService->buildSmartItinerary($destinasi, $durasi, $tipe, $anggaran, $jumlahOrang, $tanggalMulai, $tanggalSelesai);
        $plan['tipe_key'] = $tipe;

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }

    /**
     * Save guest AI trip draft in session before redirecting to login.
     */
    public function saveDraft(Request $request): JsonResponse|RedirectResponse
    {
        if (Auth::check()) {
            return $this->saveTrip($request);
        }

        [$validated, $normalizedDays, $durationDays] = $this->validateTripPayload($request);

        $meta = $request->validate([
            'jumlah_orang' => ['nullable', 'integer', 'min:1', 'max:50'],
            'tipe_key' => ['nullable', 'string', 'in:santai,petualang,keluarga,hemat,mewah,kuliner'],
            'tipe_liburan_label' => ['nullable', 'string', 'max:120'],
            'ringkasan_ai' => ['nullable', 'string', 'max:1000'],
            'tips_json' => ['nullable', 'string', 'max:5000'],
        ]);

        $decodedTips = json_decode((string) ($meta['tips_json'] ?? '[]'), true);
        $safeTips = is_array($decodedTips)
            ? array_values(array_slice(array_filter(array_map(
                fn ($tip) => is_scalar($tip) ? mb_substr(trim((string) $tip), 0, 500) : '',
                $decodedTips
            )), 0, 20))
            : [];

        $draftPlan = [
            'destinasi' => $validated['destinasi'],
            'durasi_hari' => $durationDays,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'jumlah_orang' => (int) ($meta['jumlah_orang'] ?? 1),
            'tipe_key' => $meta['tipe_key'] ?? 'santai',
            'tipe_liburan' => trim((string) ($meta['tipe_liburan_label'] ?? 'Rencana AI')) ?: 'Rencana AI',
            'ringkasan_ai' => trim((string) ($meta['ringkasan_ai'] ?? 'Draft rencana perjalanan AI Anda siap disimpan.')) ?: 'Draft rencana perjalanan AI Anda siap disimpan.',
            'estimasi_total_kegiatan' => collect($normalizedDays)->sum('total_estimasi'),
            'rekomendasi_total_anggaran' => (float) $validated['anggaran'],
            'days' => $normalizedDays,
            'tips' => $safeTips,
            'matched_destination' => null,
            'nama_perjalanan' => $validated['nama_perjalanan'],
            'catatan' => $validated['catatan'] ?? null,
        ];

        session([
            'ai_trip_draft' => $draftPlan,
            'url.intended' => route('ai.index'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect_url' => route('login'),
            ]);
        }

        return redirect()->route('login')
            ->with('success', 'Silakan masuk ke akun Anda. Draft itinerary AI Anda akan otomatis dipulihkan!');
    }

    /**
     * Save AI-generated plan as user trip in database.
     */
    public function saveTrip(Request $request): JsonResponse|RedirectResponse
    {
        [$validated, $normalizedDays] = $this->validateTripPayload($request);

        $trip = DB::transaction(function () use ($validated, $normalizedDays) {
            $start = Carbon::parse($validated['tanggal_mulai']);
            $end = Carbon::parse($validated['tanggal_selesai']);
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
                'nama_perjalanan' => $validated['nama_perjalanan'],
                'destinasi' => $validated['destinasi'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'anggaran' => $validated['anggaran'],
                'catatan' => $validated['catatan'] ?? null,
                'status' => $status,
            ]);

            foreach ($normalizedDays as $day) {
                $dayNumber = $day['hari_ke'];

                foreach ($day['activities'] as $act) {
                    Itinerary::create([
                        'trip_id' => $trip->id,
                        'hari_ke' => $dayNumber,
                        'waktu' => $act['waktu'],
                        'kegiatan' => $act['kegiatan'],
                        'lokasi' => $act['lokasi'],
                        'estimasi_biaya' => $act['estimasi_biaya'],
                        'catatan' => $act['catatan'],
                        'status' => 'pending',
                    ]);
                }
            }

            return $trip;
        });

        session()->forget('ai_trip_draft');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Rencana perjalanan AI berhasil disimpan ke akun kamu!',
                'redirect_url' => route('trips.show', $trip),
            ]);
        }

        return redirect()->route('trips.show', $trip)
            ->with('success', 'Rencana perjalanan AI "'.$trip->nama_perjalanan.'" berhasil disimpan ke Perjalanan Saya!');
    }

    /**
     * Validate and normalize trip & nested itinerary JSON payload.
     *
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>, 2: int}
     *
     * @throws ValidationException
     */
    protected function validateTripPayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_perjalanan' => 'required|string|max:255',
            'destinasi' => 'required|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'anggaran' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:2000',
            'itineraries_json' => 'required|string',
        ]);

        $start = Carbon::parse($validated['tanggal_mulai']);
        $end = Carbon::parse($validated['tanggal_selesai']);
        $durationDays = max(1, (int) $start->diffInDays($end) + 1);

        if ($durationDays > 14) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Durasi perjalanan maksimal untuk rencana AI adalah 14 hari.',
            ]);
        }

        $decoded = json_decode($validated['itineraries_json'], true);
        if (! is_array($decoded) || count($decoded) === 0 || count($decoded) > 14) {
            throw ValidationException::withMessages([
                'itineraries_json' => 'Format data itinerary tidak valid atau melebihi batas 14 hari.',
            ]);
        }

        $dayValidator = Validator::make(['days' => $decoded], [
            'days' => ['required', 'array', 'min:1', 'max:14'],
            'days.*.hari_ke' => ['required', 'integer', 'min:1', 'max:'.$durationDays],
            'days.*.judul' => ['nullable', 'string', 'max:255'],
            'days.*.activities' => ['required', 'array', 'min:1', 'max:20'],
            'days.*.activities.*.waktu' => ['nullable', 'string', 'max:50'],
            'days.*.activities.*.kegiatan' => ['required', 'string', 'max:255'],
            'days.*.activities.*.lokasi' => ['nullable', 'string', 'max:255'],
            'days.*.activities.*.estimasi_biaya' => ['nullable', 'numeric', 'min:0'],
            'days.*.activities.*.catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($dayValidator->fails()) {
            throw new ValidationException($dayValidator);
        }

        $normalizedDays = [];
        foreach ($decoded as $day) {
            $hariKe = (int) $day['hari_ke'];
            $activities = [];
            foreach ($day['activities'] as $act) {
                $activities[] = [
                    'waktu' => isset($act['waktu']) && trim((string) $act['waktu']) !== '' ? trim((string) $act['waktu']) : '09:00',
                    'kegiatan' => trim((string) $act['kegiatan']),
                    'lokasi' => isset($act['lokasi']) && trim((string) $act['lokasi']) !== '' ? trim((string) $act['lokasi']) : $validated['destinasi'],
                    'estimasi_biaya' => isset($act['estimasi_biaya']) ? (float) $act['estimasi_biaya'] : 0.0,
                    'catatan' => isset($act['catatan']) ? trim((string) $act['catatan']) : null,
                ];
            }

            $normalizedDays[] = [
                'hari_ke' => $hariKe,
                'judul' => isset($day['judul']) && trim((string) $day['judul']) !== '' ? trim((string) $day['judul']) : 'Hari ke-'.$hariKe,
                'total_estimasi' => array_sum(array_column($activities, 'estimasi_biaya')),
                'activities' => $activities,
            ];
        }

        return [$validated, $normalizedDays, $durationDays];
    }

}
