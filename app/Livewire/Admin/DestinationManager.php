<?php

namespace App\Livewire\Admin;

use App\Models\Destination;
use App\Services\PublicMediaStorage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DestinationManager extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $wilayah = '';

    public ?string $feedbackMessage = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setWilayah(string $wilayah): void
    {
        if (! in_array($wilayah, ['', 'domestik', 'internasional'], true)) {
            return;
        }

        $this->wilayah = $wilayah;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->wilayah = '';
        $this->resetPage();
    }

    public function togglePopular(int $destinationId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $destination = Destination::findOrFail($destinationId);
        $destination->is_popular = ! $destination->is_popular;
        $destination->save();

        $statusLabel = $destination->is_popular ? 'ditandai Populer' : 'diubah ke Standar';
        $this->feedbackMessage = 'Destinasi "'.$destination->nama.'" berhasil '.$statusLabel.'.';
        unset($this->destinations);
    }

    public function deleteDestination(int $destinationId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $destination = Destination::findOrFail($destinationId);
        $nama = $destination->nama;
        $gambar = $destination->gambar;

        $destination->delete();

        PublicMediaStorage::deleteIfExists($gambar, 'destinations');

        $this->feedbackMessage = 'Destinasi "'.$nama.'" berhasil dihapus dari sistem.';
        unset($this->destinations);
    }

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
    }

    #[Computed]
    public function destinations(): LengthAwarePaginator
    {
        $query = Destination::query();

        if (trim($this->search) !== '') {
            $searchTerm = trim($this->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama', 'like', "%{$searchTerm}%")
                    ->orWhere('lokasi', 'like', "%{$searchTerm}%");
            });
        }

        if ($this->wilayah !== '') {
            $query->where('wilayah', $this->wilayah);
        }

        return $query->orderBy('nama')->paginate(15);
    }

    public function render(): View
    {
        return view('livewire.admin.destination-manager');
    }
}
