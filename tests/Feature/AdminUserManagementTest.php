<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_another_users_admin_role_and_view_avatar(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $target = User::factory()->create(['is_admin' => false, 'name' => 'Traveler Target']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee($target->avatar_url);

        $this->actingAs($admin)->patch(route('admin.users.toggle-admin', $target))
            ->assertSessionHas('success');
        $this->assertTrue($target->fresh()->isAdmin());

        $this->actingAs($admin)->patch(route('admin.users.toggle-admin', $target))
            ->assertSessionHas('success');
        $this->assertFalse($target->fresh()->isAdmin());
    }

    public function test_admin_cannot_self_demote_or_self_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->patch(route('admin.users.toggle-admin', $admin))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_non_admin_is_blocked_from_admin_mutating_endpoints(): void
    {
        $regular = User::factory()->create(['is_admin' => false]);
        $other = User::factory()->create(['is_admin' => false]);

        $this->actingAs($regular)->patch(route('admin.users.toggle-admin', $other))->assertStatus(403);
        $this->actingAs($regular)->delete(route('admin.users.destroy', $other))->assertStatus(403);
        $this->actingAs($regular)->post(route('admin.destinations.store'), [
            'nama' => 'Unauthorized Dest',
            'lokasi' => 'Jakarta',
            'wilayah' => 'domestik',
            'kategori' => 'kota',
            'deskripsi' => 'Blocked.',
        ])->assertStatus(403);
    }

    public function test_deleting_user_removes_uploaded_avatar_and_trips(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);
        $avatarPath = UploadedFile::fake()->image('user.jpg')->store('avatars', 'public');
        $victim = User::factory()->create([
            'is_admin' => false,
            'avatar' => $avatarPath,
        ]);

        $trip = Trip::factory()->create(['user_id' => $victim->id]);

        Storage::disk('public')->assertExists($avatarPath);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $victim))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
        $this->assertDatabaseMissing('trips', ['id' => $trip->id]);
        Storage::disk('public')->assertMissing($avatarPath);
    }
}
