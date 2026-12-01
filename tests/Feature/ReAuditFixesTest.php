<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Expense;
use App\Models\Itinerary;
use App\Models\PackingItem;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_storage_link_exists_and_uploaded_destination_and_avatar_urls_resolve(): void
    {
        $this->assertTrue(file_exists(public_path('storage')), 'public/storage link does not exist.');

        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);
        $avatar = UploadedFile::fake()->image('avatar.jpg');
        $destPhoto = UploadedFile::fake()->image('dest.jpg');

        $this->actingAs($admin)->patch(route('profile.update'), [
            'name' => 'Admin Tester',
            'email' => $admin->email,
            'avatar' => $avatar,
        ])->assertSessionHas('success');

        $admin->refresh();
        $this->assertStringStartsWith('avatars/', $admin->avatar);
        Storage::disk('public')->assertExists($admin->avatar);
        $this->assertStringContainsString('/storage/avatars/', $admin->avatar_url);

        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'nama' => 'Pantai Kuta Baru',
            'lokasi' => 'Bali, Indonesia',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Pantai indah untuk bersantai.',
            'estimasi_biaya' => 'Rp 2.000.000',
            'rekomendasi_durasi' => '3 Hari',
            'rating' => 4.8,
            'foto' => $destPhoto,
        ])->assertRedirect(route('admin.destinations.index'));

        $dest = Destination::where('slug', 'pantai-kuta-baru')->firstOrFail();
        $this->assertStringStartsWith('destinations/', $dest->gambar);
        Storage::disk('public')->assertExists($dest->gambar);
        $this->assertStringContainsString('/storage/destinations/', $dest->image_url);
    }

    public function test_admin_can_create_and_edit_destination_coordinates_with_validation(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Create form renders coordinate inputs
        $this->actingAs($admin)->get(route('admin.destinations.create'))
            ->assertStatus(200)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false);

        // Invalid coordinates fail validation
        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'nama' => 'Destinasi Invalid Coord',
            'lokasi' => 'Jakarta',
            'wilayah' => 'domestik',
            'kategori' => 'kota',
            'deskripsi' => 'Test validation.',
            'latitude' => 95.5,
            'longitude' => -200.0,
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        // Valid coordinates succeed
        $this->actingAs($admin)->post(route('admin.destinations.store'), [
            'nama' => 'Nusa Penida Indah',
            'lokasi' => 'Klungkung, Bali',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Pulau eksotis di selatan Bali.',
            'latitude' => -8.727807,
            'longitude' => 115.544423,
        ])->assertRedirect(route('admin.destinations.index'));

        $destination = Destination::where('slug', 'nusa-penida-indah')->firstOrFail();
        $this->assertEquals(-8.727807, $destination->latitude);
        $this->assertEquals(115.544423, $destination->longitude);

        // Public show page plots exact coordinates on Leaflet map
        $this->get(route('destinasi.show', $destination))
            ->assertStatus(200)
            ->assertSee('-8.727807')
            ->assertSee('115.544423');

        // Edit form displays pre-filled coordinates & updates them
        $this->actingAs($admin)->get(route('admin.destinations.edit', $destination))
            ->assertStatus(200)
            ->assertSee('-8.727807')
            ->assertSee('115.544423');

        $this->actingAs($admin)->put(route('admin.destinations.update', $destination), [
            'nama' => 'Nusa Penida Indah',
            'lokasi' => 'Klungkung, Bali',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Pulau eksotis di selatan Bali.',
            'latitude' => -8.735,
            'longitude' => 115.555,
        ])->assertRedirect(route('admin.destinations.index'));

        $destination->refresh();
        $this->assertEquals(-8.735, $destination->latitude);
        $this->assertEquals(115.555, $destination->longitude);
    }

    public function test_route_scoped_bindings_prevent_accessing_child_resources_under_wrong_parent_trip(): void
    {
        $user = User::factory()->create();

        $tripA = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip A',
            'destinasi' => 'Bali',
            'tanggal_mulai' => now()->addDays(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(5)->format('Y-m-d'),
            'anggaran' => 3000000,
        ]);

        $tripB = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip B',
            'destinasi' => 'Lombok',
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(13)->format('Y-m-d'),
            'anggaran' => 4000000,
        ]);

        $expenseB = Expense::create([
            'trip_id' => $tripB->id,
            'user_id' => $user->id,
            'judul' => 'Hotel Trip B',
            'nominal' => 800000,
            'kategori' => 'akomodasi',
            'tanggal' => now()->format('Y-m-d'),
        ]);

        $packingB = PackingItem::create([
            'trip_id' => $tripB->id,
            'user_id' => $user->id,
            'nama_barang' => 'Kamera Trip B',
            'kategori' => 'Gadget & Elektronik',
            'jumlah' => 1,
            'is_packed' => false,
        ]);

        $itineraryB = Itinerary::create([
            'trip_id' => $tripB->id,
            'hari_ke' => 1,
            'waktu' => '09:00',
            'kegiatan' => 'Surfing Trip B',
            'status' => 'pending',
        ]);

        // Cross-parent access must return 404 due to Route::scopeBindings()
        $this->actingAs($user)->delete(route('trips.expenses.destroy', [$tripA, $expenseB]))
            ->assertStatus(404);

        $this->actingAs($user)->put(route('trips.expenses.update', [$tripA, $expenseB]), [
            'judul' => 'Tampered',
            'nominal' => 1000,
            'kategori' => 'lainnya',
        ])->assertStatus(404);

        $this->actingAs($user)->patch(route('trips.packing.toggle', [$tripA, $packingB]))
            ->assertStatus(404);

        $this->actingAs($user)->delete(route('trips.packing.destroy', [$tripA, $packingB]))
            ->assertStatus(404);

        $this->actingAs($user)->patch(route('trips.itineraries.toggle', [$tripA, $itineraryB]))
            ->assertStatus(404);

        $this->actingAs($user)->delete(route('trips.itineraries.destroy', [$tripA, $itineraryB]))
            ->assertStatus(404);

        // Accessing under true parent Trip B succeeds
        $this->actingAs($user)->patch(route('trips.packing.toggle', [$tripB, $packingB]))
            ->assertRedirect();
        $this->assertTrue($packingB->fresh()->is_packed);
    }

    public function test_ai_page_includes_copy_to_clipboard_buttons_and_toast(): void
    {
        $response = $this->get(route('ai.index'));

        $response->assertStatus(200);
        $response->assertSee('copyFullPlanBtn');
        $response->assertSee('copyTipsBtn');
        $response->assertSee('copyToast');
        $response->assertSee('copyTextToClipboard');
    }

    public function test_public_shareable_itinerary_lifecycle_and_privacy_isolation(): void
    {
        $owner = User::factory()->create([
            'name' => 'Pemilik Rahasia',
            'email' => 'owner.secret@example.com',
            'telepon' => '081999888777',
        ]);
        $otherUser = User::factory()->create();

        $trip = Trip::create([
            'user_id' => $owner->id,
            'nama_perjalanan' => 'Eksplorasi Jogja Istimewa',
            'destinasi' => 'Yogyakarta',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(7)->format('Y-m-d'),
            'anggaran' => 4750000,
            'catatan' => 'Kode booking rahasia: XYZ-999111',
            'status' => 'planned',
        ]);

        Itinerary::create([
            'trip_id' => $trip->id,
            'hari_ke' => 1,
            'waktu' => '10:00',
            'kegiatan' => 'Mengunjungi Candi Prambanan',
            'lokasi' => 'Sleman, Yogyakarta',
            'estimasi_biaya' => 50000,
            'status' => 'pending',
        ]);

        Expense::create([
            'trip_id' => $trip->id,
            'user_id' => $owner->id,
            'judul' => 'Pembayaran Hotel Privat',
            'nominal' => 1200000,
            'kategori' => 'akomodasi',
            'tanggal' => now()->format('Y-m-d'),
        ]);

        PackingItem::create([
            'trip_id' => $trip->id,
            'user_id' => $owner->id,
            'nama_barang' => 'Paspor & Kartu ATM',
            'kategori' => 'Dokumen & Uang',
            'jumlah' => 1,
            'is_packed' => true,
        ]);

        // Non-owner cannot toggle or regenerate share link
        $this->actingAs($otherUser)->patch(route('trips.share.toggle', $trip))->assertStatus(403);
        $this->actingAs($otherUser)->post(route('trips.share.regenerate', $trip))->assertStatus(403);

        // Owner enables sharing
        $this->actingAs($owner)->patch(route('trips.share.toggle', $trip))
            ->assertRedirect(route('trips.show', $trip));

        $trip->refresh();
        $this->assertTrue($trip->is_shared);
        $this->assertNotEmpty($trip->share_token);

        $firstToken = $trip->share_token;

        // Logout to simulate an unauthenticated public visitor
        $this->post(route('logout'));
        $this->assertGuest();

        // Unauthenticated visitor can view shared itinerary read-only
        $publicResponse = $this->get(route('trips.shared', $firstToken));
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Eksplorasi Jogja Istimewa');
        $publicResponse->assertSee('Yogyakarta');
        $publicResponse->assertSee('Mengunjungi Candi Prambanan');
        $publicResponse->assertSee('Sleman, Yogyakarta');
        $publicResponse->assertSee('sharedRouteMap');

        // Sensitive and private owner data must NOT be exposed
        $publicResponse->assertDontSee('Pemilik Rahasia');
        $publicResponse->assertDontSee('owner.secret@example.com');
        $publicResponse->assertDontSee('081999888777');
        $publicResponse->assertDontSee('4.750.000');
        $publicResponse->assertDontSee('XYZ-999111');
        $publicResponse->assertDontSee('Pembayaran Hotel Privat');
        $publicResponse->assertDontSee('Paspor &amp; Kartu ATM');

        // Owner regenerates share token -> old token becomes invalid (404), new token works
        $this->actingAs($owner)->post(route('trips.share.regenerate', $trip))
            ->assertRedirect(route('trips.show', $trip));

        $trip->refresh();
        $this->assertNotEquals($firstToken, $trip->share_token);

        $this->get(route('trips.shared', $firstToken))->assertStatus(404);
        $this->get(route('trips.shared', $trip->share_token))->assertStatus(200);

        // Owner disables sharing -> link returns 404
        $this->actingAs($owner)->patch(route('trips.share.toggle', $trip))
            ->assertRedirect(route('trips.show', $trip));

        $this->assertFalse($trip->fresh()->is_shared);
        $this->get(route('trips.shared', $trip->share_token))->assertStatus(404);
    }
}
