<?php

namespace Tests\Feature;

use App\Livewire\Admin\DestinationManager;
use App\Livewire\Admin\UserManager;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use App\Services\PublicMediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicMediaStorageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: ?string, 1: string}>
     */
    public static function unsafeMediaPathsProvider(): array
    {
        return [
            'null path' => [null, 'avatars'],
            'empty string' => ['', 'avatars'],
            'parent directory traversal' => ['avatars/../sensitive.jpg', 'avatars'],
            'deep traversal' => ['avatars/../../.env', 'avatars'],
            'nested subdirectory' => ['avatars/nested/photo.jpg', 'avatars'],
            'backslash traversal' => ['avatars\\..\\sensitive.jpg', 'avatars'],
            'null byte injection' => ["avatars/photo.jpg\0.png", 'avatars'],
            'hidden dotfile' => ['avatars/.htaccess', 'avatars'],
            'disallowed php extension' => ['avatars/shell.php', 'avatars'],
            'directory only' => ['avatars/', 'avatars'],
            'external url' => ['https://example.com/avatars/photo.jpg', 'avatars'],
            'wrong prefix' => ['destinations/photo.jpg', 'avatars'],
            'disallowed target directory' => ['private/photo.jpg', 'private'],
        ];
    }

    #[DataProvider('unsafeMediaPathsProvider')]
    public function test_rejects_unsafe_or_traversal_media_paths(?string $path, string $directory): void
    {
        $this->assertFalse(PublicMediaStorage::isSafePath($path, $directory));
    }

    public function test_accepts_valid_uploaded_image_paths(): void
    {
        $this->assertTrue(PublicMediaStorage::isSafePath('avatars/abc123_XYZ-09.jpg', 'avatars'));
        $this->assertTrue(PublicMediaStorage::isSafePath('avatars/user.photo.png', 'avatars'));
        $this->assertTrue(PublicMediaStorage::isSafePath('destinations/bali_beach.webp', 'destinations'));
    }

    public function test_delete_user_in_livewire_user_manager_removes_valid_avatar_and_blocks_traversal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('sensitive.jpg', 'protected-content');

        $admin = User::factory()->create(['is_admin' => true]);
        $compromisedUser = User::factory()->create([
            'is_admin' => false,
            'avatar' => 'avatars/../sensitive.jpg',
        ]);
        $validAvatar = UploadedFile::fake()->image('valid.jpg')->store('avatars', 'public');
        $validUser = User::factory()->create([
            'is_admin' => false,
            'avatar' => $validAvatar,
        ]);
        $missingFileUser = User::factory()->create([
            'is_admin' => false,
            'avatar' => 'avatars/does-not-exist.jpg',
        ]);

        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('deleteUser', $compromisedUser->id)
            ->call('deleteUser', $validUser->id)
            ->call('deleteUser', $missingFileUser->id);

        $this->assertModelMissing($compromisedUser);
        $this->assertModelMissing($validUser);
        $this->assertModelMissing($missingFileUser);
        Storage::disk('public')->assertExists('sensitive.jpg');
        Storage::disk('public')->assertMissing($validAvatar);
    }

    public function test_admin_user_controller_and_profile_update_block_avatar_path_traversal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('sensitive.jpg', 'protected-content');

        $admin = User::factory()->create(['is_admin' => true]);
        $victim = User::factory()->create([
            'is_admin' => false,
            'avatar' => 'avatars/../sensitive.jpg',
        ]);
        $profileUser = User::factory()->create([
            'avatar' => 'avatars/../sensitive.jpg',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $victim))
            ->assertSessionHas('success');

        $this->actingAs($profileUser)
            ->patch(route('profile.update'), [
                'name' => $profileUser->name,
                'email' => $profileUser->email,
                'avatar' => UploadedFile::fake()->image('replacement.jpg'),
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertModelMissing($victim);
        Storage::disk('public')->assertExists('sensitive.jpg');
        Storage::disk('public')->assertExists($profileUser->fresh()->avatar);
    }

    public function test_destination_deletion_blocks_path_traversal_and_removes_valid_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('sensitive.jpg', 'protected-content');

        $admin = User::factory()->create(['is_admin' => true]);
        $compromisedDest = Destination::create([
            'nama' => 'Destinasi Kompromi',
            'slug' => 'destinasi-kompromi',
            'lokasi' => 'Jakarta',
            'wilayah' => 'domestik',
            'kategori' => 'kota',
            'deskripsi' => 'Deskripsi uji keamanan.',
            'gambar' => 'destinations/../sensitive.jpg',
        ]);
        $validImage = UploadedFile::fake()->image('bali.jpg')->store('destinations', 'public');
        $validDest = Destination::create([
            'nama' => 'Destinasi Valid',
            'slug' => 'destinasi-valid',
            'lokasi' => 'Bali',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Deskripsi destinasi valid.',
            'gambar' => $validImage,
        ]);

        Livewire::actingAs($admin)
            ->test(DestinationManager::class)
            ->call('deleteDestination', $compromisedDest->id);

        $this->actingAs($admin)
            ->delete(route('admin.destinations.destroy', $validDest))
            ->assertRedirect(route('admin.destinations.index'));

        $this->assertModelMissing($compromisedDest);
        $this->assertModelMissing($validDest);
        Storage::disk('public')->assertExists('sensitive.jpg');
        Storage::disk('public')->assertMissing($validImage);
    }

    public function test_model_media_accessors_fallback_safely_for_traversal_paths(): void
    {
        $user = new User([
            'name' => 'Test User',
            'avatar' => 'avatars/../sensitive.jpg',
        ]);
        $destination = new Destination([
            'nama' => 'Test Dest',
            'gambar' => 'destinations/../sensitive.jpg',
        ]);

        $this->assertStringContainsString('ui-avatars.com', $user->avatar_url);
        $this->assertStringEndsWith('/images/lombok.jpg', $destination->image_url);
    }

    public function test_deleting_user_with_multiple_trips_removes_all_trips_without_orphans(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $livewireVictim = User::factory()->create(['is_admin' => false]);
        $controllerVictim = User::factory()->create(['is_admin' => false]);

        $livewireTrips = Trip::factory()->count(5)->create(['user_id' => $livewireVictim->id]);
        $controllerTrips = Trip::factory()->count(5)->create(['user_id' => $controllerVictim->id]);

        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('deleteUser', $livewireVictim->id);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $controllerVictim))
            ->assertSessionHas('success');

        $this->assertModelMissing($livewireVictim);
        $this->assertModelMissing($controllerVictim);
        $this->assertSame(0, Trip::whereIn('id', $livewireTrips->pluck('id'))->count());
        $this->assertSame(0, Trip::whereIn('id', $controllerTrips->pluck('id'))->count());
    }

    public function test_updating_destination_or_profile_without_new_upload_preserves_existing_media(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'avatar' => 'avatars/existing-avatar.jpg',
        ]);
        $destination = Destination::create([
            'nama' => 'Pantai Senggigi',
            'slug' => 'pantai-senggigi',
            'lokasi' => 'Lombok, NTB',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Pantai indah di barat Lombok.',
            'gambar' => 'destinations/existing-photo.jpg',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.destinations.update', $destination), [
                'nama' => 'Pantai Senggigi Baru',
                'lokasi' => 'Lombok Barat, NTB',
                'wilayah' => 'domestik',
                'kategori' => 'pantai',
                'deskripsi' => 'Deskripsi diperbarui tanpa upload foto baru.',
                'gambar' => '',
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => 'Admin Updated',
                'email' => $admin->email,
                'avatar' => null,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('destinations/existing-photo.jpg', $destination->fresh()->gambar);
        $this->assertSame('avatars/existing-avatar.jpg', $admin->fresh()->avatar);
    }
}
