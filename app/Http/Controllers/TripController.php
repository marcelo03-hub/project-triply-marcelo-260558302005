<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Trip;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TripController extends Controller
{
    /**
     * Display a listing of the user's trips.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $query = Trip::query()
            ->where('user_id', $userId)
            ->orderBy('tanggal_mulai', 'asc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $searchTerm = $request->input('q');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama_perjalanan', 'like', "%{$searchTerm}%")
                    ->orWhere('destinasi', 'like', "%{$searchTerm}%");
            });
        }

        $trips = $query->paginate(9)->withQueryString();

        $aggregates = Trip::where('user_id', $userId)
            ->selectRaw(
                "COUNT(*) as total, SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned, SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed"
            )
            ->first();

        $stats = [
            'total' => (int) ($aggregates->total ?? 0),
            'planned' => (int) ($aggregates->planned ?? 0),
            'ongoing' => (int) ($aggregates->ongoing ?? 0),
            'completed' => (int) ($aggregates->completed ?? 0),
        ];

        return view('trips.index', compact('trips', 'stats'));
    }

    /**
     * Show the form for creating a new trip.
     */
    public function create(Request $request): View
    {
        $destinasi = $request->query('destinasi', '');
        $destinations = Destination::orderBy('nama')->get();

        return view('trips.create', compact('destinasi', 'destinations'));
    }

    /**
     * Store a newly created trip in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_perjalanan' => 'required|string|max:255',
            'destinasi' => 'required|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'anggaran' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:2000',
            'status' => 'nullable|in:planned,ongoing,completed',
        ]);

        if (empty($validated['status'])) {
            $today = Carbon::today();
            $start = Carbon::parse($validated['tanggal_mulai']);
            $end = Carbon::parse($validated['tanggal_selesai']);

            if ($today->lt($start)) {
                $validated['status'] = 'planned';
            } elseif ($today->gt($end)) {
                $validated['status'] = 'completed';
            } else {
                $validated['status'] = 'ongoing';
            }
        }

        $validated['user_id'] = Auth::id();

        $trip = Trip::create($validated);

        return redirect()->route('trips.show', $trip)
            ->with('success', 'Rencana perjalanan "'.$trip->nama_perjalanan.'" berhasil disimpan!');
    }

    /**
     * Display the specified trip.
     */
    public function show(Trip $trip): View
    {
        Gate::authorize('view', $trip);

        $trip->load(['itineraries', 'expenses', 'packingItems', 'user']);
        $start = Carbon::parse($trip->tanggal_mulai);
        $end = Carbon::parse($trip->tanggal_selesai);
        $durationDays = max(1, (int) $start->diffInDays($end) + 1);

        $itinerariesByDay = $trip->itineraries->groupBy('hari_ke');
        $outOfRangeItineraries = $trip->itineraries->where('hari_ke', '>', $durationDays)->groupBy('hari_ke');
        $totalItineraryCost = $trip->totalItineraryCost();
        $totalActualExpense = $trip->totalActualExpense();

        $expenses = $trip->expenses;
        $expensesByCategory = $expenses->groupBy(fn ($item) => strtolower($item->kategori))->map(fn ($group) => $group->sum('nominal'));

        $packingItems = $trip->packingItems;
        $totalPacking = $packingItems->count();
        $packedCount = $packingItems->where('is_packed', true)->count();
        $packingPercentage = $totalPacking > 0 ? round(($packedCount / $totalPacking) * 100) : 0;
        $packingByCategory = $packingItems->groupBy('kategori');
        $standardPackingCats = ['Dokumen & Uang', 'Pakaian', 'Gadget & Elektronik', 'Obat & Toiletries', 'Aksesoris & Lainnya'];
        $allPackingCats = collect($standardPackingCats)->merge($packingByCategory->keys())->unique()->values();
        $destination = $trip->findDestination();

        // Simple default budget breakdown suggestion
        $anggaran = (float) $trip->anggaran;
        $budgetBreakdown = [
            'transport' => [
                'name' => 'Transportasi & Tiket',
                'amount' => $anggaran * 0.35,
                'percentage' => 35,
                'icon' => '✈️',
            ],
            'hotel' => [
                'name' => 'Penginapan & Hotel',
                'amount' => $anggaran * 0.30,
                'percentage' => 30,
                'icon' => '🏨',
            ],
            'food' => [
                'name' => 'Kuliner & Makanan',
                'amount' => $anggaran * 0.18,
                'percentage' => 18,
                'icon' => '🍜',
            ],
            'attraction' => [
                'name' => 'Wisata & Aktivitas',
                'amount' => $anggaran * 0.12,
                'percentage' => 12,
                'icon' => '🎟️',
            ],
            'emergency' => [
                'name' => 'Dana Darurat & Lainnya',
                'amount' => $anggaran * 0.05,
                'percentage' => 5,
                'icon' => '🛡️',
            ],
        ];

        return view('trips.show', compact(
            'trip',
            'durationDays',
            'budgetBreakdown',
            'itinerariesByDay',
            'outOfRangeItineraries',
            'totalItineraryCost',
            'totalActualExpense',
            'expenses',
            'expensesByCategory',
            'packingItems',
            'totalPacking',
            'packedCount',
            'packingPercentage',
            'packingByCategory',
            'allPackingCats',
            'destination'
        ));
    }

    /**
     * Show the form for editing the specified trip.
     */
    public function edit(Trip $trip): View
    {
        Gate::authorize('update', $trip);

        $destinations = Destination::orderBy('nama')->get();

        return view('trips.edit', compact('trip', 'destinations'));
    }

    /**
     * Update the specified trip in storage.
     */
    public function update(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $validated = $request->validate([
            'nama_perjalanan' => 'required|string|max:255',
            'destinasi' => 'required|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'anggaran' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:2000',
            'status' => 'required|in:planned,ongoing,completed',
        ]);

        $trip->update($validated);

        return redirect()->route('trips.show', $trip)
            ->with('success', 'Rencana perjalanan berhasil diperbarui!');
    }

    /**
     * Remove the specified trip from storage.
     */
    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);

        $nama = $trip->nama_perjalanan;
        $trip->delete();

        return redirect()->route('trips.index')
            ->with('success', 'Perjalanan "'.$nama.'" berhasil dihapus.');
    }

    /**
     * Display the Jadwal Perjalanan (Schedule & Itinerary) feature page.
     */
    public function jadwal(): View
    {
        $userId = Auth::id();
        $trips = Trip::with('itineraries')
            ->where('user_id', $userId)
            ->orderBy('tanggal_mulai', 'asc')
            ->get();

        $ongoingTrips = $trips->where('status', 'ongoing');
        $plannedTrips = $trips->where('status', 'planned');
        $completedTrips = $trips->where('status', 'completed');

        return view('jadwal', compact('trips', 'ongoingTrips', 'plannedTrips', 'completedTrips'));
    }

    /**
     * Display the Anggaran Perjalanan (Budget Tracker & Calculator) feature page.
     */
    public function anggaran(): View
    {
        $userId = Auth::id();
        $trips = Trip::with(['itineraries', 'expenses'])
            ->where('user_id', $userId)
            ->orderBy('tanggal_mulai', 'desc')
            ->get();

        $totalAnggaran = (float) $trips->sum('anggaran');
        $totalActualExpense = (float) $trips->sum(fn ($trip) => $trip->expenses->sum('nominal'));
        $remainingBudget = $totalAnggaran - $totalActualExpense;
        $averageAnggaran = $trips->count() > 0 ? $totalAnggaran / $trips->count() : 0;
        $maxTrip = $trips->sortByDesc('anggaran')->first();

        // Calculate distribution by destination
        $budgetByDestination = $trips->groupBy('destinasi')->map(function ($group) {
            return [
                'total' => $group->sum('anggaran'),
                'actual' => $group->sum(fn ($trip) => $trip->expenses->sum('nominal')),
                'count' => $group->count(),
            ];
        })->sortByDesc('total');

        return view('anggaran', compact('trips', 'totalAnggaran', 'totalActualExpense', 'remainingBudget', 'averageAnggaran', 'maxTrip', 'budgetByDestination'));
    }

    /**
     * Export Trip Itinerary and Details as PDF.
     */
    public function exportPdf(Trip $trip): Response
    {
        Gate::authorize('view', $trip);

        $trip->load(['itineraries', 'user', 'expenses', 'packingItems']);
        $start = Carbon::parse($trip->tanggal_mulai);
        $end = Carbon::parse($trip->tanggal_selesai);
        $durationDays = max(1, (int) $start->diffInDays($end) + 1);
        $itinerariesByDay = $trip->itineraries->groupBy('hari_ke');
        $outOfRangeItineraries = $trip->itineraries->where('hari_ke', '>', $durationDays)->groupBy('hari_ke');
        $totalItineraryCost = $trip->totalItineraryCost();
        $totalActualExpense = $trip->totalActualExpense();
        $remainingBudget = (float) $trip->anggaran - $totalActualExpense;
        $expenses = $trip->expenses;
        $packingItems = $trip->packingItems;
        $totalPacking = $packingItems->count();
        $packedCount = $packingItems->where('is_packed', true)->count();

        $pdf = Pdf::loadView('trips.pdf', compact(
            'trip',
            'durationDays',
            'itinerariesByDay',
            'outOfRangeItineraries',
            'totalItineraryCost',
            'totalActualExpense',
            'remainingBudget',
            'expenses',
            'packingItems',
            'totalPacking',
            'packedCount'
        ));

        $filename = 'Triply-Itinerary-'.Str::slug($trip->nama_perjalanan).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Toggle public sharing status for a trip.
     */
    public function toggleShare(Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        if ($trip->is_shared) {
            $trip->is_shared = false;
            $trip->save();

            return redirect()->route('trips.show', $trip)
                ->with('success', 'Link berbagi publik berhasil dinonaktifkan.');
        }

        if (empty($trip->share_token)) {
            $trip->share_token = Str::random(32);
        }

        $trip->is_shared = true;
        $trip->save();

        return redirect()->route('trips.show', $trip)
            ->with('success', 'Link berbagi itinerary publik berhasil diaktifkan!');
    }

    /**
     * Regenerate the public share token for a trip.
     */
    public function regenerateShareToken(Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $trip->share_token = Str::random(32);
        $trip->is_shared = true;
        $trip->save();

        return redirect()->route('trips.show', $trip)
            ->with('success', 'Link berbagi baru berhasil dibuat. Link lama tidak lagi berlaku.');
    }

    /**
     * Display a publicly shared read-only itinerary.
     */
    public function shared(string $token): View
    {
        $trip = Trip::with('itineraries')
            ->where('share_token', $token)
            ->where('is_shared', true)
            ->firstOrFail();

        $start = Carbon::parse($trip->tanggal_mulai);
        $end = Carbon::parse($trip->tanggal_selesai);
        $durationDays = max(1, (int) $start->diffInDays($end) + 1);
        $itinerariesByDay = $trip->itineraries->groupBy('hari_ke');
        $outOfRangeItineraries = $trip->itineraries->where('hari_ke', '>', $durationDays)->groupBy('hari_ke');
        $destination = $trip->findDestination();

        return view('trips.shared', compact(
            'trip',
            'durationDays',
            'itinerariesByDay',
            'outOfRangeItineraries',
            'destination'
        ));
    }
}
