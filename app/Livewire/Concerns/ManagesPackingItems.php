<?php

namespace App\Livewire\Concerns;

use App\Models\PackingItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

trait ManagesPackingItems
{
    public string $packNamaBarang = '';

    public string $packKategori = 'Pakaian';

    public int $packJumlah = 1;

    #[Locked]
    public ?int $editingPackingId = null;

    public string $editPackNamaBarang = '';

    public string $editPackKategori = 'Pakaian';

    public int $editPackJumlah = 1;

    public function addPackingItem(): void
    {
        Gate::authorize('update', $this->trip);
        Gate::authorize('create', [PackingItem::class, $this->trip]);

        $validated = $this->validate([
            'packNamaBarang' => ['required', 'string', 'max:255'],
            'packKategori' => ['required', 'string', 'max:50'],
            'packJumlah' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $this->trip->packingItems()->create([
            'user_id' => Auth::id(),
            'nama_barang' => $validated['packNamaBarang'],
            'kategori' => $validated['packKategori'],
            'jumlah' => (int) $validated['packJumlah'],
            'is_packed' => false,
        ]);

        $nama = $validated['packNamaBarang'];
        $this->packNamaBarang = '';
        $this->packJumlah = 1;
        $this->activeTab = 'packing';
        $this->feedbackMessage = 'Barang "'.$nama.'" berhasil ditambahkan ke checklist!';
    }

    public function openEditPacking(int $packingItemId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->packingItems()->findOrFail($packingItemId);
        Gate::authorize('update', $item);

        $this->editingPackingId = $item->id;
        $this->editPackNamaBarang = $item->nama_barang;
        $this->editPackKategori = $item->kategori;
        $this->editPackJumlah = (int) $item->jumlah;
        $this->resetValidation();
    }

    public function closeEditPacking(): void
    {
        $this->editingPackingId = null;
        $this->resetValidation();
    }

    public function updatePackingItem(): void
    {
        Gate::authorize('update', $this->trip);

        if ($this->editingPackingId === null) {
            return;
        }

        $item = $this->trip->packingItems()->findOrFail($this->editingPackingId);
        Gate::authorize('update', $item);

        $validated = $this->validate([
            'editPackNamaBarang' => ['required', 'string', 'max:255'],
            'editPackKategori' => ['required', 'string', 'max:50'],
            'editPackJumlah' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $item->update([
            'nama_barang' => $validated['editPackNamaBarang'],
            'kategori' => $validated['editPackKategori'],
            'jumlah' => (int) $validated['editPackJumlah'],
        ]);

        $this->closeEditPacking();
        $this->activeTab = 'packing';
        $this->feedbackMessage = 'Barang bawaan berhasil diperbarui!';
    }

    public function togglePackingItem(int $packingItemId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->packingItems()->findOrFail($packingItemId);
        Gate::authorize('update', $item);

        $item->update([
            'is_packed' => ! $item->is_packed,
        ]);

        $statusMsg = $item->is_packed ? 'sudah disiapkan' : 'dikembalikan ke belum siap';
        $this->activeTab = 'packing';
        $this->feedbackMessage = 'Barang "'.$item->nama_barang.'" '.$statusMsg.'!';
    }

    public function deletePackingItem(int $packingItemId): void
    {
        Gate::authorize('update', $this->trip);

        $item = $this->trip->packingItems()->findOrFail($packingItemId);
        Gate::authorize('delete', $item);

        $nama = $item->nama_barang;
        $item->delete();

        $this->activeTab = 'packing';
        $this->feedbackMessage = 'Barang "'.$nama.'" berhasil dihapus.';
    }
}
