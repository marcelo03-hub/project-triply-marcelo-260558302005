<?php

namespace Tests\Feature;

use App\Models\Itinerary;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Attacker',
            'email' => 'attacker@triply.id',
            'password' => Hash::make('password123'),
            'is_admin' => true,
        ]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    public function test_admin_destination_rejects_unsafe_image_urls(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'nama' => 'Destinasi XSS URL',
            'lokasi' => 'Jakarta',
            'wilayah' => 'domestik',
            'kategori' => 'kota',
            'deskripsi' => 'Test URL berbahaya.',
            'gambar' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('gambar');

        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'nama' => 'Destinasi Traversal',
            'lokasi' => 'Jakarta',
            'wilayah' => 'domestik',
            'kategori' => 'kota',
            'deskripsi' => 'Test traversal.',
            'gambar' => 'images/../../.env',
        ])->assertSessionHasErrors('gambar');
    }

    public function test_deleting_user_as_admin_also_removes_their_trips_without_orphans(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $victim = User::factory()->create(['is_admin' => false]);

        $trip = Trip::factory()->create([
            'user_id' => $victim->id,
            'nama_perjalanan' => 'Trip Milik User Dihapus',
        ]);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $victim))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
        $this->assertDatabaseMissing('trips', ['id' => $trip->id]);
    }

    public function test_guest_ai_draft_is_also_restored_after_registration(): void
    {
        $validGen = $this->postJson(route('ai.generate'), [
            'destinasi' => 'Lombok',
            'durasi_hari' => 2,
            'tipe_liburan' => 'santai',
        ])->assertStatus(200);

        $plan = $validGen->json('data');

        $this->post(route('ai.draft'), [
            'nama_perjalanan' => 'Lombok Draft Register',
            'destinasi' => $plan['destinasi'],
            'tanggal_mulai' => $plan['tanggal_mulai'],
            'tanggal_selesai' => $plan['tanggal_selesai'],
            'anggaran' => $plan['rekomendasi_total_anggaran'],
            'catatan' => 'Catatan register',
            'itineraries_json' => json_encode($plan['days']),
            'jumlah_orang' => 2,
            'tipe_key' => 'santai',
            'tipe_liburan_label' => $plan['tipe_liburan'],
            'ringkasan_ai' => $plan['ringkasan_ai'],
            'tips_json' => json_encode($plan['tips']),
        ])->assertRedirect(route('login'));

        $registerResp = $this->post(route('register'), [
            'name' => 'New Draft User',
            'email' => 'newdraft@triply.id',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $registerResp->assertRedirect(route('ai.index'));
        $this->get(route('ai.index'))
            ->assertStatus(200)
            ->assertSee('Draft rencana perjalanan AI Anda sebelum login telah dipulihkan');
    }

    public function test_web_responses_include_baseline_security_headers(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('<meta name="csrf-token"', false);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
    }

    public function test_itinerary_supports_optional_coordinates_validation_and_persistence(): void
    {
        $user = User::factory()->create();
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip Peta Presisi',
            'destinasi' => 'Pulau Bali',
            'tanggal_mulai' => now()->addDays(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(4)->format('Y-m-d'),
            'anggaran' => 4000000,
        ]);

        // Out-of-bounds coordinates rejected
        $this->actingAs($user)->post(route('trips.itineraries.store', $trip), [
            'hari_ke' => 1,
            'kegiatan' => 'Koordinat Invalid',
            'latitude' => 120.5,
            'longitude' => -250.0,
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        // Valid coordinates stored
        $this->actingAs($user)->post(route('trips.itineraries.store', $trip), [
            'hari_ke' => 1,
            'waktu' => '10:00',
            'kegiatan' => 'Sunset Tanah Lot',
            'lokasi' => 'Tabanan, Bali',
            'latitude' => -8.621213,
            'longitude' => 115.086807,
        ])->assertRedirect(route('trips.show', $trip));

        $item = Itinerary::where('trip_id', $trip->id)->firstOrFail();
        $this->assertEquals(-8.621213, $item->latitude);
        $this->assertEquals(115.086807, $item->longitude);

        // Update coordinates
        $this->actingAs($user)->put(route('trips.itineraries.update', [$trip, $item]), [
            'hari_ke' => 1,
            'waktu' => '16:30',
            'kegiatan' => 'Sunset Uluwatu',
            'lokasi' => 'Badung, Bali',
            'latitude' => -8.829143,
            'longitude' => 115.084907,
            'status' => 'pending',
        ])->assertRedirect(route('trips.show', $trip));

        $item->refresh();
        $this->assertEquals(-8.829143, $item->latitude);
        $this->assertEquals(115.084907, $item->longitude);

        $this->actingAs($user)->get(route('trips.show', $trip))
            ->assertStatus(200)
            ->assertSee('-8.829143')
            ->assertSee('115.084907');
    }

    public function test_branded_error_pages_and_health_check_work(): void
    {
        $this->get('/up')->assertStatus(200);

        $this->get('/halaman-tidak-ditemukan-triply-404')
            ->assertStatus(404)
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Triply');

        $regularUser = User::factory()->create(['is_admin' => false]);
        $this->actingAs($regularUser)->get(route('admin.destinations.index'))
            ->assertStatus(403)
            ->assertSee('Anda Tidak Memiliki Akses');
    }
}
