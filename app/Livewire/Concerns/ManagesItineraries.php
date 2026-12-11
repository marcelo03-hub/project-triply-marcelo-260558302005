<?php

namespace App\Livewire\Concerns;

use App\Models\Itinerary;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

trait ManagesItineraries
{
    public int $itnHariKe = 1;

    public string $itnWaktu = '';

    public string $itnKegiatan = '';

    public string $itnLokasi = '';

    public string $itnEstimasiBiaya = '';

    public string $itnCatatan = '';

    public string $itnLatitude = '';

    public string $itnLongitude = '';

    #[Locked]
    public ?int $editingItineraryId = null;

    public bool $editItnWasOutOfRange = false;

    public int $editItnHariKe = 1;

    public string $editItnWaktu = '';

    public string $editItnKegiatan = '';

    public string $editItnLokasi = '';

    public string $editItnEstimasiBiaya = '0';

    public string $editItnCatatan = '';

    public string $editItnLatitude = '';

    public string $editItnLongitude = '';

    public string $editItnStatus = 'pending';

    public function addItinerary(): void
    {
        Gate::authorize('update', $this->trip);
        Gate::authorize('create', [Itinerary::class, $this->trip]);

        $durationDays = $this->durationDays();

        $validated = $this->validate([
            'itnHariKe' => ['required', 'integer', 'min:1', 'max:'.$durationDays],
            'itnWaktu' => ['nullable', 'string', 'max:50'],
            'itnKegiatan' => ['required', 'string', 'max:255'],
            'itnLokasi' => ['nullable', 'string', 'max:255'],
            'itnCatatan' => ['nullable', 'string', 'max:1000'],
            'itnEstimasiBiaya' => ['nullable', 'numeric', 'min:0'],
            'itnLatitude' => ['nullable', 'numeric', 'between:-90,90'],
            'itnLongitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'itnHariKe.max' => "Hari kegiatan tidak boleh melebihi durasi trip ({$durationDays} hari).",
        ]);

        $this->trip->itineraries()->create([
            'hari_ke' => (int) $validated['itnHariKe'],
            'waktu' => $validated['itnWaktu'] !== '' ? $validated['itnWaktu'] : null,
            'kegiatan' => $validated['itnKegiatan'],
            'lokasi' => $validated['itnLokasi'] !== '' ? $validated['itnLokasi'] : null,
            'catatan' => $validated['itnCatatan'] !== '' ? $validated['itnCatatan'] : null,
            'estimasi_biaya' => ($validated['itnEstimasiBiaya'] !== '' && $validated['itnEstimasiBiaya'] !== null) ? (float) $validated['itnEstimasiBiaya'] : 0,
            'latitude' => ($validated['itnLatitude'] !== '' && $validated['itnLatitude'] !== null) ? (float) $validated['itnLatitude'] : null,
            'longitude' => ($validated['itnLongitude'] !== '' && $validated['itnLongitude'] !== null) ? (float) $validated['itnLongitude'] : null,
            'status' => 'pending',
        ]);

        $hariKe = (int) $validated['itnHariKe'];
        $this->reset(['itnWaktu', 'itnKegiatan', 'itnLokasi', 'itnEstimasiBiaya', 'itnCatatan', 'itnLatitude', 'itnLongitude']);
        $this->feedbackMessage = 'Kegiatan itinerary hari ke-'.$hariKe.' berhasil ditambahkan!';
        $this->dispatchMapRefresh();
    }

    public function openEditItinerary(int $itineraryId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->itineraries()->findOrFail($itineraryId);
        Gate::authorize('update', $item);

        $durationDays = $this->durationDays();
        $this->editingItineraryId = $item->id;
        $this->editItnWasOutOfRange = $item->hari_ke > $durationDays;
        $this->editItnHariKe = min($item->hari_ke, $durationDays);
        $this->editItnWaktu = (string) ($item->waktu ?? '');
        $this->editItnKegiatan = $item->kegiatan;
        $this->editItnLokasi = (string) ($item->lokasi ?? '');
        $this->editItnEstimasiBiaya = (string) (float) $item->estimasi_biaya;
        $this->editItnCatatan = (string) ($item->catatan ?? '');
        $this->editItnLatitude = $item->latitude !== null ? (string) $item->latitude : '';
        $this->editItnLongitude = $item->longitude !== null ? (string) $item->longitude : '';
        $this->editItnStatus = $item->status === 'completed' ? 'completed' : 'pending';
        $this->resetValidation();
    }

    public function closeEditItinerary(): void
    {
        $this->editingItineraryId = null;
        $this->editItnWasOutOfRange = false;
        $this->resetValidation();
    }

    public function updateItinerary(): void
    {
        Gate::authorize('update', $this->trip);

        if ($this->editingItineraryId === null) {
            return;
        }

        $item = $this->trip->itineraries()->findOrFail($this->editingItineraryId);
        Gate::authorize('update', $item);

        $durationDays = $this->durationDays();

        $validated = $this->validate([
            'editItnHariKe' => ['required', 'integer', 'min:1', 'max:'.$durationDays],
            'editItnWaktu' => ['nullable', 'string', 'max:50'],
            'editItnKegiatan' => ['required', 'string', 'max:255'],
            'editItnLokasi' => ['nullable', 'string', 'max:255'],
            'editItnCatatan' => ['nullable', 'string', 'max:1000'],
            'editItnEstimasiBiaya' => ['nullable', 'numeric', 'min:0'],
            'editItnLatitude' => ['nullable', 'numeric', 'between:-90,90'],
            'editItnLongitude' => ['nullable', 'numeric', 'between:-180,180'],
            'editItnStatus' => ['required', 'in:pending,completed'],
        ], [
            'editItnHariKe.max' => "Hari kegiatan tidak boleh melebihi durasi trip ({$durationDays} hari).",
        ]);

        $item->update([
            'hari_ke' => (int) $validated['editItnHariKe'],
            'waktu' => $validated['editItnWaktu'] !== '' ? $validated['editItnWaktu'] : null,
            'kegiatan' => $validated['editItnKegiatan'],
            'lokasi' => $validated['editItnLokasi'] !== '' ? $validated['editItnLokasi'] : null,
            'catatan' => $validated['editItnCatatan'] !== '' ? $validated['editItnCatatan'] : null,
            'estimasi_biaya' => ($validated['editItnEstimasiBiaya'] !== '' && $validated['editItnEstimasiBiaya'] !== null) ? (float) $validated['editItnEstimasiBiaya'] : 0,
            'latitude' => ($validated['editItnLatitude'] !== '' && $validated['editItnLatitude'] !== null) ? (float) $validated['editItnLatitude'] : null,
            'longitude' => ($validated['editItnLongitude'] !== '' && $validated['editItnLongitude'] !== null) ? (float) $validated['editItnLongitude'] : null,
            'status' => $validated['editItnStatus'],
        ]);

        $this->closeEditItinerary();
        $this->feedbackMessage = 'Kegiatan itinerary berhasil diperbarui!';
        $this->dispatchMapRefresh();
    }

    public function toggleItinerary(int $itineraryId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->itineraries()->findOrFail($itineraryId);
        Gate::authorize('update', $item);

        $newStatus = $item->status === 'completed' ? 'pending' : 'completed';
        $item->update(['status' => $newStatus]);

        $statusText = $newStatus === 'completed' ? 'ditandai selesai' : 'dikembalikan ke pending';
        $this->feedbackMessage = 'Kegiatan "'.$item->kegiatan.'" '.$statusText.'!';
    }

    public function deleteItinerary(int $itineraryId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->itineraries()->findOrFail($itineraryId);
        Gate::authorize('delete', $item);

        $kegiatan = $item->kegiatan;
        $item->delete();

        $this->feedbackMessage = 'Kegiatan "'.$kegiatan.'" berhasil dihapus dari itinerary.';
        $this->dispatchMapRefresh();
    }
}
