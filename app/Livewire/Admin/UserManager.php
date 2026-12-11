<?php

namespace App\Livewire\Admin;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class UserManager extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $role = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setRole(string $role): void
    {
        if (! in_array($role, ['', 'admin', 'user'], true)) {
            return;
        }

        $this->role = $role;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->role = '';
        $this->resetPage();
    }

    public function toggleAdmin(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $user = User::findOrFail($userId);

        if ($user->id === Auth::id()) {
            $this->errorMessage = 'Anda tidak dapat mengubah status role akun Anda sendiri.';

            return;
        }

        DB::transaction(function () use ($user): void {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->is_admin = ! $lockedUser->is_admin;
            $lockedUser->save();
            $user->is_admin = $lockedUser->is_admin;
        });

        $status = $user->is_admin ? 'dijadikan Administrator' : 'diubah menjadi Pengguna Biasa';
        $this->feedbackMessage = 'Role akun '.$user->name.' berhasil '.$status.'!';
        unset($this->users, $this->stats);
    }

    public function deleteUser(int $userId): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $user = User::findOrFail($userId);

        if ($user->id === Auth::id()) {
            $this->errorMessage = 'Anda tidak dapat menghapus akun Anda sendiri saat sedang login.';

            return;
        }

        $nama = $user->name;
        $avatar = $user->avatar;

        DB::transaction(function () use ($user) {
            $user->trips()->each(function (Trip $trip): void {
                $trip->delete();
            });
            $user->delete();
        });

        if ($avatar && str_starts_with($avatar, 'avatars/')) {
            Storage::disk('public')->delete($avatar);
        }

        $this->feedbackMessage = 'Akun pengguna "'.$nama.'" beserta data perjalanannya berhasil dihapus.';
        unset($this->users, $this->stats);
    }

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $query = User::withCount('trips');

        if (trim($this->search) !== '') {
            $searchTerm = trim($this->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        if ($this->role === 'admin') {
            $query->where('is_admin', true);
        } elseif ($this->role === 'user') {
            $query->where('is_admin', false);
        }

        return $query->latest()->paginate(15);
    }

    /**
     * @return array{total: int, admins: int, travelers: int}
     */
    #[Computed]
    public function stats(): array
    {
        $total = User::count();
        $admins = User::where('is_admin', true)->count();

        return [
            'total' => $total,
            'admins' => $admins,
            'travelers' => max(0, $total - $admins),
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.user-manager');
    }
}
