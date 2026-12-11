<?php

namespace App\Livewire;

use App\Models\Trip;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TripList extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public ?string $feedbackMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        if (! in_array($status, ['', 'planned', 'ongoing', 'completed'], true)) {
            return;
        }

        $this->status = $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->resetPage();
    }

    public function deleteTrip(int $tripId): void
    {
        $trip = Trip::where('user_id', Auth::id())->findOrFail($tripId);
        Gate::authorize('delete', $trip);

        $nama = $trip->nama_perjalanan;
        $trip->delete();

        $this->feedbackMessage = 'Perjalanan "'.$nama.'" berhasil dihapus.';
        unset($this->trips, $this->stats);
    }

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
    }

    #[Computed]
    public function trips(): LengthAwarePaginator
    {
        $query = Trip::query()
            ->where('user_id', Auth::id())
            ->orderBy('tanggal_mulai', 'asc');

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if (trim($this->search) !== '') {
            $searchTerm = trim($this->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama_perjalanan', 'like', "%{$searchTerm}%")
                    ->orWhere('destinasi', 'like', "%{$searchTerm}%");
            });
        }

        return $query->paginate(9);
    }

    /**
     * @return array{total: int, planned: int, ongoing: int, completed: int}
     */
    #[Computed]
    public function stats(): array
    {
        $aggregates = Trip::where('user_id', Auth::id())
            ->selectRaw(
                "COUNT(*) as total, SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned, SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed"
            )
            ->first();

        return [
            'total' => (int) ($aggregates->total ?? 0),
            'planned' => (int) ($aggregates->planned ?? 0),
            'ongoing' => (int) ($aggregates->ongoing ?? 0),
            'completed' => (int) ($aggregates->completed ?? 0),
        ];
    }

    public function render(): View
    {
        return view('livewire.trip-list');
    }
}
