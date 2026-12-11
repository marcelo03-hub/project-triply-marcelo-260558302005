<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Expense;
use App\Models\Itinerary;
use App\Models\PackingItem;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MasterAuditVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_uses_vite_and_not_tailwind_v3_cdn(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertDontSee('cdn.tailwindcss.com', false);
        $response->assertSee('/build/assets/', false);
    }

    public function test_demo_credentials_are_hidden_unless_explicitly_enabled_in_local(): void
    {
        Config::set('app.show_demo_credentials', false);

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('traveler@triply.id');
        $response->assertDontSee('password123');
        $response->assertDontSee('admin@triply.id');
    }

    public function test_admin_destinations_show_route_is_excluded_and_never_returns_500(): void
    {
        $this->assertFalse(Route::has('admin.destinations.show'));

        $admin = User::factory()->create(['is_admin' => true]);
        $destination = Destination::create([
            'nama' => 'Pulau Komodo',
            'slug' => 'pulau-komodo',
            'lokasi' => 'NTT',
            'wilayah' => 'domestik',
            'kategori' => 'alam',
            'deskripsi' => 'Habitat komodo.',
        ]);

        $response = $this->actingAs($admin)->get('/admin/destinations/'.$destination->id);
        $this->assertNotEquals(500, $response->getStatusCode());
    }

    public function test_ai_trip_controller_index_enforces_idor_protection(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $tripA = Trip::factory()->create([
            'user_id' => $userA->id,
            'destinasi' => 'Destinasi Milik A',
            'anggaran' => 7770000,
        ]);

        $tripB = Trip::factory()->create([
            'user_id' => $userB->id,
            'destinasi' => 'Rahasia Milik B',
            'anggaran' => 9990000,
        ]);

        // User A accesses their own trip -> allowed
        $this->actingAs($userA)->get(route('ai.index', ['trip_id' => $tripA->id]))
            ->assertStatus(200)
            ->assertSee('Destinasi Milik A');

        // User A accesses User B's trip -> denied (403)
        $this->actingAs($userA)->get(route('ai.index', ['trip_id' => $tripB->id]))
            ->assertStatus(403);

        // Guest accesses private trip -> denied (redirect to login)
        $this->post(route('logout'));
        $this->get(route('ai.index', ['trip_id' => $tripB->id]))
            ->assertRedirect(route('login'));

        // Invalid trip ID -> safely handled without 500
        $this->actingAs($userA)->get(route('ai.index', ['trip_id' => 999999]))
            ->assertStatus(200)
            ->assertDontSee('Rahasia Milik B');
    }

    public function test_xss_payload_is_safely_escaped_in_ai_maps_and_shared_views(): void
    {
        $payload = '<img src=x onerror=alert(1)>';
        $user = User::factory()->create();

        // AI view uses safe DOM textContent, not unsafe innerHTML concatenation
        $aiPage = $this->get(route('ai.index'));
        $aiPage->assertStatus(200);
        $aiPage->assertDontSee('dayCard.innerHTML =', false);
        $aiPage->assertDontSee('li.innerHTML =', false);

        // AI generate returns JSON containing the string without executing anything
        $gen = $this->postJson(route('ai.generate'), [
            'destinasi' => $payload,
            'durasi_hari' => 2,
            'tipe_liburan' => 'santai',
        ]);
        $gen->assertStatus(200);

        // Saving XSS payload in trip/itinerary renders escaped text on show & shared views
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip '.$payload,
            'destinasi' => $payload,
            'tanggal_mulai' => now()->addDays(1)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(2)->format('Y-m-d'),
            'anggaran' => 1000000,
        ]);
        $trip->forceFill([
            'share_token' => 'SafeToken123456',
            'is_shared' => true,
        ])->save();

        Itinerary::create([
            'trip_id' => $trip->id,
            'hari_ke' => 1,
            'waktu' => '10:00',
            'kegiatan' => 'Visit '.$payload,
            'lokasi' => 'Spot '.$payload,
            'status' => 'pending',
        ]);

        $showResponse = $this->actingAs($user)->get(route('trips.show', $trip));
        $showResponse->assertStatus(200);
        $showResponse->assertDontSee($payload, false);
        $showResponse->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);

        $this->post(route('logout'));
        $sharedResponse = $this->get(route('trips.shared', 'SafeToken123456'));
        $sharedResponse->assertStatus(200);
        $sharedResponse->assertDontSee($payload, false);
        $sharedResponse->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_itinerary_crud_duration_validation_and_out_of_range_visibility(): void
    {
        $user = User::factory()->create();
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip 2 Hari',
            'destinasi' => 'Bandung',
            'tanggal_mulai' => now()->addDays(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(3)->format('Y-m-d'), // 2 days
            'anggaran' => 2000000,
        ]);

        // Creating itinerary exceeding 2 days fails validation
        $this->actingAs($user)->post(route('trips.itineraries.store', $trip), [
            'hari_ke' => 5,
            'kegiatan' => 'Melebihi durasi',
        ])->assertSessionHasErrors('hari_ke');

        // Create valid itinerary item
        $this->actingAs($user)->post(route('trips.itineraries.store', $trip), [
            'hari_ke' => 1,
            'waktu' => '09:00',
            'kegiatan' => 'Sarapan Pagi',
            'lokasi' => 'Braga',
            'estimasi_biaya' => 50000,
        ])->assertRedirect(route('trips.show', $trip));

        $item = Itinerary::where('trip_id', $trip->id)->firstOrFail();

        // Update itinerary item
        $this->actingAs($user)->put(route('trips.itineraries.update', [$trip, $item]), [
            'hari_ke' => 2,
            'waktu' => '14:00',
            'kegiatan' => 'Makan Siang Diperbarui',
            'lokasi' => 'Dago',
            'estimasi_biaya' => 120000,
            'catatan' => 'Catatan baru',
            'status' => 'completed',
        ])->assertRedirect(route('trips.show', $trip));

        $item->refresh();
        $this->assertEquals(2, $item->hari_ke);
        $this->assertEquals('Makan Siang Diperbarui', $item->kegiatan);
        $this->assertEquals('completed', $item->status);

        // Legacy/out-of-range itinerary (e.g. hari_ke = 5) is NEVER hidden on show view
        Itinerary::create([
            'trip_id' => $trip->id,
            'hari_ke' => 5,
            'kegiatan' => 'Jadwal Lama Hari 5',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('trips.show', $trip))
            ->assertStatus(200)
            ->assertSee('Jadwal di Luar Durasi Trip')
            ->assertSee('Jadwal Lama Hari 5');
    }

    public function test_expense_crud_budget_page_and_pdf_integration(): void
    {
        $user = User::factory()->create();
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip Budget Check',
            'destinasi' => 'Lombok',
            'tanggal_mulai' => now()->addDays(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(4)->format('Y-m-d'),
            'anggaran' => 5000000,
        ]);

        // Store expense
        $this->actingAs($user)->post(route('trips.expenses.store', $trip), [
            'judul' => 'Sewa Mobil Awal',
            'nominal' => 1000000,
            'kategori' => 'transportasi',
            'tanggal' => now()->format('Y-m-d'),
        ])->assertSessionHas('success');

        $expense = Expense::where('trip_id', $trip->id)->firstOrFail();

        // Update expense
        $this->actingAs($user)->put(route('trips.expenses.update', [$trip, $expense]), [
            'judul' => 'Sewa Mobil Updated',
            'nominal' => 1500000,
            'kategori' => 'transportasi',
            'tanggal' => now()->format('Y-m-d'),
            'catatan' => 'Termasuk BBM',
        ])->assertSessionHas('success');

        $this->assertEquals(1500000, (int) $expense->fresh()->nominal);

        // Budget page distinguishes planned (5.000.000), actual (1.500.000), remaining (3.500.000)
        $budgetPage = $this->actingAs($user)->get(route('anggaran'));
        $budgetPage->assertStatus(200);
        $budgetPage->assertSee('Anggaran Direncanakan');
        $budgetPage->assertSee('Pengeluaran Aktual');
        $budgetPage->assertSee('Sisa Anggaran');
        $budgetPage->assertSee('Rp 5.000.000', false);
        $budgetPage->assertSee('Rp 1.500.000', false);
        $budgetPage->assertSee('Rp 3.500.000', false);

        // PDF renders without error and returns application/pdf
        $pdfResponse = $this->actingAs($user)->get(route('trips.pdf', $trip));
        $pdfResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertNotEmpty($pdfResponse->getContent());
    }

    public function test_packing_checklist_edit_and_custom_category_visibility(): void
    {
        $user = User::factory()->create();
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip Gunung',
            'destinasi' => 'Gunung Bromo',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(7)->format('Y-m-d'),
            'anggaran' => 2500000,
        ]);

        // Store item with non-standard custom category
        $this->actingAs($user)->post(route('trips.packing.store', $trip), [
            'nama_barang' => 'Sepatu Trekking',
            'kategori' => 'Perlengkapan Mendaki',
            'jumlah' => 1,
        ])->assertSessionHas('success');

        $item = PackingItem::where('trip_id', $trip->id)->firstOrFail();

        // Update packing item
        $this->actingAs($user)->put(route('trips.packing.update', [$trip, $item]), [
            'nama_barang' => 'Sepatu Gunung Waterproof',
            'kategori' => 'Perlengkapan Mendaki',
            'jumlah' => 2,
        ])->assertSessionHas('success');

        // Custom category MUST be visible (never silently hidden!)
        $this->actingAs($user)->get(route('trips.show', $trip))
            ->assertStatus(200)
            ->assertSee('Perlengkapan Mendaki')
            ->assertSee('Sepatu Gunung Waterproof');
    }

    public function test_guest_ai_draft_is_restored_after_login_and_validated_on_save(): void
    {
        $user = User::factory()->create([
            'email' => 'draftuser@triply.id',
            'password' => Hash::make('secret1234'),
        ]);

        $genResponse = $this->postJson(route('ai.generate'), [
            'destinasi' => 'Yogyakarta',
            'durasi_hari' => 3,
            'tipe_liburan' => 'budaya', // invalid should fail
        ]);
        $genResponse->assertStatus(422);

        $validGen = $this->postJson(route('ai.generate'), [
            'destinasi' => 'Yogyakarta',
            'durasi_hari' => 3,
            'tipe_liburan' => 'kuliner',
        ])->assertStatus(200);

        $plan = $validGen->json('data');

        // Guest saves draft -> stored in session & redirected to login
        $draftResp = $this->post(route('ai.draft'), [
            'nama_perjalanan' => 'Kuliner Jogja AI',
            'destinasi' => $plan['destinasi'],
            'tanggal_mulai' => $plan['tanggal_mulai'],
            'tanggal_selesai' => $plan['tanggal_selesai'],
            'anggaran' => $plan['rekomendasi_total_anggaran'],
            'catatan' => 'Draft catatan',
            'itineraries_json' => json_encode($plan['days']),
            'jumlah_orang' => 2,
            'tipe_liburan_label' => $plan['tipe_liburan'],
            'ringkasan_ai' => $plan['ringkasan_ai'],
            'tips_json' => json_encode($plan['tips']),
        ]);

        $draftResp->assertRedirect(route('login'));
        $this->assertNotNull(session('ai_trip_draft'));

        // User logs in -> redirected to intended /ai with restored draft
        $loginResp = $this->post(route('login'), [
            'email' => 'draftuser@triply.id',
            'password' => 'secret1234',
        ]);
        $loginResp->assertRedirect(route('ai.index'));

        $aiRestored = $this->get(route('ai.index'));
        $aiRestored->assertStatus(200);
        $aiRestored->assertSee('Draft rencana perjalanan AI Anda sebelum login telah dipulihkan');

        // Reject invalid nested payload / duration > 14 days
        $this->postJson(route('ai.save-trip'), [
            'nama_perjalanan' => 'Trip Terlalu Panjang',
            'destinasi' => 'Bali',
            'tanggal_mulai' => now()->addDays(1)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(25)->format('Y-m-d'),
            'anggaran' => 5000000,
            'itineraries_json' => json_encode($plan['days']),
        ])->assertStatus(422);

        // Valid save stores trip & itineraries with 'pending' status (never 'planned')
        $this->post(route('ai.save-trip'), [
            'nama_perjalanan' => 'Kuliner Jogja AI',
            'destinasi' => $plan['destinasi'],
            'tanggal_mulai' => $plan['tanggal_mulai'],
            'tanggal_selesai' => $plan['tanggal_selesai'],
            'anggaran' => $plan['rekomendasi_total_anggaran'],
            'catatan' => 'Draft catatan',
            'itineraries_json' => json_encode($plan['days']),
        ])->assertRedirect();

        $savedTrip = Trip::where('nama_perjalanan', 'Kuliner Jogja AI')->firstOrFail();
        $this->assertEquals($user->id, $savedTrip->user_id);
        $this->assertEquals('planned', $savedTrip->status);
        $this->assertNull(session('ai_trip_draft'));

        $firstItn = $savedTrip->itineraries()->firstOrFail();
        $this->assertEquals('pending', $firstItn->status);
    }

    public function test_database_seeder_assigns_coordinates_and_trip_owners(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tokyo = Destination::where('slug', 'tokyo-kyoto-jepang')->firstOrFail();
        $this->assertNotNull($tokyo->latitude);
        $this->assertNotNull($tokyo->longitude);

        $tripsWithoutOwner = Trip::whereNull('user_id')->count();
        $this->assertEquals(0, $tripsWithoutOwner);
    }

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
