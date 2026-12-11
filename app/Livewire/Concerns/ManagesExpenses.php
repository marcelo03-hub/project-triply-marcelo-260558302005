<?php

namespace App\Livewire\Concerns;

use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

trait ManagesExpenses
{
    public string $expJudul = '';

    public string $expNominal = '';

    public string $expKategori = 'transportasi';

    public string $expTanggal = '';

    public string $expCatatan = '';

    #[Locked]
    public ?int $editingExpenseId = null;

    public string $editExpJudul = '';

    public string $editExpNominal = '0';

    public string $editExpKategori = 'transportasi';

    public string $editExpTanggal = '';

    public string $editExpCatatan = '';

    public function addExpense(): void
    {
        Gate::authorize('update', $this->trip);
        Gate::authorize('create', [Expense::class, $this->trip]);

        $this->expKategori = strtolower(trim($this->expKategori));

        $validated = $this->validate([
            'expJudul' => ['required', 'string', 'max:255'],
            'expNominal' => ['required', 'numeric', 'min:0'],
            'expKategori' => ['required', 'string', 'in:transportasi,akomodasi,makanan,tiket,tiket wisata,belanja,lainnya'],
            'expTanggal' => ['nullable', 'date'],
            'expCatatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->trip->expenses()->create([
            'user_id' => Auth::id(),
            'judul' => $validated['expJudul'],
            'nominal' => (float) $validated['expNominal'],
            'kategori' => $validated['expKategori'],
            'tanggal' => $validated['expTanggal'] !== '' ? $validated['expTanggal'] : null,
            'catatan' => $validated['expCatatan'] !== '' ? $validated['expCatatan'] : null,
        ]);

        $judul = $validated['expJudul'];
        $this->reset(['expJudul', 'expNominal', 'expCatatan']);
        $this->expKategori = 'transportasi';
        $this->expTanggal = date('Y-m-d');
        $this->activeTab = 'expenses';
        $this->feedbackMessage = 'Pengeluaran "'.$judul.'" berhasil dicatat!';
    }

    public function openEditExpense(int $expenseId): void
    {
        Gate::authorize('update', $this->trip);

        $expense = $this->trip->expenses()->findOrFail($expenseId);
        Gate::authorize('update', $expense);

        $normalizedKat = strtolower($expense->kategori);
        if ($normalizedKat === 'tiket') {
            $normalizedKat = 'tiket wisata';
        }

        $this->editingExpenseId = $expense->id;
        $this->editExpJudul = $expense->judul;
        $this->editExpNominal = (string) (float) $expense->nominal;
        $this->editExpKategori = $normalizedKat;
        $this->editExpTanggal = $expense->tanggal ? Carbon::parse($expense->tanggal)->format('Y-m-d') : '';
        $this->editExpCatatan = (string) ($expense->catatan ?? '');
        $this->resetValidation();
    }

    public function closeEditExpense(): void
    {
        $this->editingExpenseId = null;
        $this->resetValidation();
    }

    public function updateExpense(): void
    {
        Gate::authorize('update', $this->trip);

        if ($this->editingExpenseId === null) {
            return;
        }

        $expense = $this->trip->expenses()->findOrFail($this->editingExpenseId);
        Gate::authorize('update', $expense);

        $this->editExpKategori = strtolower(trim($this->editExpKategori));

        $validated = $this->validate([
            'editExpJudul' => ['required', 'string', 'max:255'],
            'editExpNominal' => ['required', 'numeric', 'min:0'],
            'editExpKategori' => ['required', 'string', 'in:transportasi,akomodasi,makanan,tiket,tiket wisata,belanja,lainnya'],
            'editExpTanggal' => ['nullable', 'date'],
            'editExpCatatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update([
            'judul' => $validated['editExpJudul'],
            'nominal' => (float) $validated['editExpNominal'],
            'kategori' => $validated['editExpKategori'],
            'tanggal' => $validated['editExpTanggal'] !== '' ? $validated['editExpTanggal'] : null,
            'catatan' => $validated['editExpCatatan'] !== '' ? $validated['editExpCatatan'] : null,
        ]);

        $judul = $expense->judul;
        $this->closeEditExpense();
        $this->activeTab = 'expenses';
        $this->feedbackMessage = 'Pengeluaran "'.$judul.'" berhasil diperbarui!';
    }

    public function deleteExpense(int $expenseId): void
    {
        Gate::authorize('update', $this->trip);

        $expense = $this->trip->expenses()->findOrFail($expenseId);
        Gate::authorize('delete', $expense);

        $judul = $expense->judul;
        $expense->delete();

        $this->activeTab = 'expenses';
        $this->feedbackMessage = 'Pengeluaran "'.$judul.'" berhasil dihapus.';
    }
}
