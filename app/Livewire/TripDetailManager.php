<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesExpenses;
use App\Livewire\Concerns\ManagesItineraries;
use App\Livewire\Concerns\ManagesPackingItems;
use App\Models\Destination;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class TripDetailManager extends Component
{
    use ManagesExpenses;
    use ManagesItineraries;
    use ManagesPackingItems;

    public Trip $trip;

    #[Url(as: 'tab', except: 'itinerary')]
    public string $activeTab = 'itinerary';

    public ?string $feedbackMessage = null;

    public function mount(Trip $trip): void
    {
        Gate::authorize('view', $trip);

        $this->trip = $trip;
        $this->expTanggal = date('Y-m-d');

        if (! in_array($this->activeTab, ['itinerary', 'expenses', 'packing', 'map'], true)) {
            $this->activeTab = 'itinerary';
        }
    }

    public function switchTab(string $tab): void
    {
        if (! in_array($tab, ['itinerary', 'expenses', 'packing', 'map'], true)) {
            return;
        }

        $this->activeTab = $tab;

        if ($tab === 'map') {
            $this->dispatchMapRefresh();
        }
    }

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
    }

    public function toggleShare(): void
    {
        Gate::authorize('update', $this->trip);

        if ($this->trip->is_shared) {
            $this->trip->is_shared = false;
            $this->trip->save();
            $this->feedbackMessage = 'Link berbagi publik berhasil dinonaktifkan.';

            return;
        }

        if (empty($this->trip->share_token)) {
            $this->trip->share_token = Str::random(32);
        }

        $this->trip->is_shared = true;
        $this->trip->save();
        $this->feedbackMessage = 'Link berbagi itinerary publik berhasil diaktifkan!';
    }

    public function regenerateShareToken(): void
    {
        Gate::authorize('update', $this->trip);

        $this->trip->share_token = Str::random(32);
        $this->trip->is_shared = true;
        $this->trip->save();
        $this->feedbackMessage = 'Link berbagi baru berhasil dibuat. Link lama tidak lagi berlaku.';
    }

    protected function durationDays(): int
    {
        $start = Carbon::parse($this->trip->tanggal_mulai);
        $end = Carbon::parse($this->trip->tanggal_selesai);

        return max(1, (int) $start->diffInDays($end) + 1);
    }

    /**
     * Build waypoint coordinates payload for the Leaflet route map.
     *
     * @return array{baseLat: float, baseLng: float, destinationName: string, waypoints: array<int, array<string, mixed>>}
     */
    protected function buildMapPayload(?Destination $destination = null): array
    {
        $destination ??= $this->trip->findDestination();
        $baseLat = $destination ? (float) $destination->display_latitude : -8.409518;
        $baseLng = $destination ? (float) $destination->display_longitude : 115.188919;

        $itineraries = $this->trip->relationLoaded('itineraries')
            ? $this->trip->itineraries
            : $this->trip->itineraries()->get();

        $waypoints = [];
        foreach ($itineraries as $idx => $itn) {
            $latOffset = $itn->latitude !== null
                ? (float) $itn->latitude
                : $baseLat + (($idx % 4 + 1) * 0.02 * (($idx % 2 === 0) ? 1 : -1));
            $lngOffset = $itn->longitude !== null
                ? (float) $itn->longitude
                : $baseLng + (($idx % 3 + 1) * 0.02 * (($idx % 2 !== 0) ? 1 : -1));

            $waypoints[] = [
                'id' => $itn->id,
                'hari' => $itn->hari_ke,
                'waktu' => $itn->waktu ?: 'Jadwal Hari ke-'.$itn->hari_ke,
                'kegiatan' => $itn->kegiatan,
                'lokasi' => $itn->lokasi ?: $this->trip->destinasi,
                'biaya' => (float) $itn->estimasi_biaya,
                'lat' => (float) $latOffset,
                'lng' => (float) $lngOffset,
            ];
        }

        return [
            'baseLat' => $baseLat,
            'baseLng' => $baseLng,
            'destinationName' => $this->trip->destinasi,
            'waypoints' => $waypoints,
        ];
    }

    protected function dispatchMapRefresh(): void
    {
        $this->trip->load('itineraries');
        $payload = $this->buildMapPayload();

        $this->dispatch('trip-map-refresh', payload: $payload);
    }

    public function render(): View
    {
        $this->trip->load(['itineraries', 'expenses', 'packingItems', 'user']);

        $durationDays = $this->durationDays();
        $itinerariesByDay = $this->trip->itineraries->groupBy('hari_ke');
        $outOfRangeItineraries = $this->trip->itineraries->where('hari_ke', '>', $durationDays)->groupBy('hari_ke');
        $totalItineraryCost = $this->trip->totalItineraryCost();
        $totalActualExpense = $this->trip->totalActualExpense();

        $expenses = $this->trip->expenses;
        $expensesByCategory = $expenses
            ->groupBy(fn ($item) => strtolower($item->kategori))
            ->map(fn ($group) => $group->sum('nominal'));

        $packingItems = $this->trip->packingItems;
        $totalPacking = $packingItems->count();
        $packedCount = $packingItems->where('is_packed', true)->count();
        $packingPercentage = $totalPacking > 0 ? (int) round(($packedCount / $totalPacking) * 100) : 0;
        $packingByCategory = $packingItems->groupBy('kategori');
        $standardPackingCats = ['Dokumen & Uang', 'Pakaian', 'Gadget & Elektronik', 'Obat & Toiletries', 'Aksesoris & Lainnya'];
        $allPackingCats = collect($standardPackingCats)->merge($packingByCategory->keys())->unique()->values();
        $destination = $this->trip->findDestination();
        $mapPayload = $this->buildMapPayload($destination);

        $anggaran = (float) $this->trip->anggaran;
        $budgetBreakdown = [
            'transport' => ['name' => 'Transportasi & Tiket', 'amount' => $anggaran * 0.35, 'percentage' => 35, 'icon' => '✈️'],
            'hotel' => ['name' => 'Penginapan & Hotel', 'amount' => $anggaran * 0.30, 'percentage' => 30, 'icon' => '🏨'],
            'food' => ['name' => 'Kuliner & Makanan', 'amount' => $anggaran * 0.18, 'percentage' => 18, 'icon' => '🍜'],
            'attraction' => ['name' => 'Wisata & Aktivitas', 'amount' => $anggaran * 0.12, 'percentage' => 12, 'icon' => '🎟️'],
            'emergency' => ['name' => 'Dana Darurat & Lainnya', 'amount' => $anggaran * 0.05, 'percentage' => 5, 'icon' => '🛡️'],
        ];

        return view('livewire.trip-detail-manager', compact(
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
            'destination',
            'mapPayload'
        ));
    }
}
