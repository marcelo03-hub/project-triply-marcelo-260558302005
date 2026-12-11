<?php

namespace App\Livewire;

use App\Models\Destination;
use App\Models\FavoriteDestination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DestinationCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $wilayah = 'all';

    #[Url(except: 'all')]
    public string $kategori = 'all';

    public ?string $feedbackMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setWilayah(string $wilayah): void
    {
        if (! in_array($wilayah, ['all', 'domestik', 'internasional'], true)) {
            return;
        }

        $this->wilayah = $wilayah;
        $this->resetPage();
    }

    public function setKategori(string $kategori): void
    {
        if (! in_array($kategori, ['all', 'pantai', 'alam', 'budaya', 'kota', 'religi'], true)) {
            return;
        }

        $this->kategori = $kategori;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->wilayah = 'all';
        $this->kategori = 'all';
        $this->resetPage();
    }

    public function toggleFavorite(int $destinationId): mixed
    {
        if (! Auth::check()) {
            return $this->redirectRoute('login');
        }

        $destination = Destination::findOrFail($destinationId);
        $userId = Auth::id();

        $existing = FavoriteDestination::where('user_id', $userId)
            ->where('destination_id', $destination->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $this->feedbackMessage = 'Destinasi "'.$destination->nama.'" dihapus dari favorit.';
        } else {
            FavoriteDestination::create([
                'user_id' => $userId,
                'destination_id' => $destination->id,
            ]);
            $this->feedbackMessage = 'Destinasi "'.$destination->nama.'" berhasil ditambahkan ke favorit!';
        }

        unset($this->favoriteIds);

        return null;
    }

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
    }

    #[Computed]
    public function destinations(): LengthAwarePaginator
    {
        $query = Destination::query();

        if ($this->wilayah !== '' && $this->wilayah !== 'all') {
            $query->where('wilayah', $this->wilayah);
        }

        if ($this->kategori !== '' && $this->kategori !== 'all') {
            $query->where('kategori', $this->kategori);
        }

        if (trim($this->search) !== '') {
            $searchTerm = trim($this->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama', 'like', "%{$searchTerm}%")
                    ->orWhere('lokasi', 'like', "%{$searchTerm}%")
                    ->orWhere('deskripsi', 'like', "%{$searchTerm}%")
                    ->orWhere('highlight', 'like', "%{$searchTerm}%");
            });
        }

        return $query->orderByDesc('is_popular')->orderBy('nama')->paginate(12);
    }

    /**
     * @return array{total: int, domestik: int, internasional: int}
     */
    #[Computed]
    public function stats(): array
    {
        $aggregates = Destination::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN wilayah = 'domestik' THEN 1 ELSE 0 END) as domestik, SUM(CASE WHEN wilayah = 'internasional' THEN 1 ELSE 0 END) as internasional"
        )->first();

        return [
            'total' => (int) ($aggregates->total ?? 0),
            'domestik' => (int) ($aggregates->domestik ?? 0),
            'internasional' => (int) ($aggregates->internasional ?? 0),
        ];
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function favoriteIds(): array
    {
        if (! Auth::check()) {
            return [];
        }

        return Auth::user()->favorites()->pluck('destination_id')->all();
    }

    public function render(): View
    {
        return view('livewire.destination-catalog');
    }
}
