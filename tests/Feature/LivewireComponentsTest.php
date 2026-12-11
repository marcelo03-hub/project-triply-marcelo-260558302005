<?php

namespace Tests\Feature;

use App\Livewire\Admin\DestinationManager;
use App\Livewire\Admin\UserManager;
use App\Livewire\AiTripAssistant;
use App\Livewire\DestinationCatalog;
use App\Livewire\TripDetailManager;
use App\Livewire\TripList;
use App\Models\Destination;
use App\Models\Expense;
use App\Models\FavoriteDestination;
use App\Models\Itinerary;
use App\Models\PackingItem;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_destination_catalog_filters_searches_and_toggles_favorites(): void
    {
        $user = User::factory()->create();

        $bali = Destination::create([
            'nama' => 'Pulau Bali',
            'slug' => 'pulau-bali',
            'lokasi' => 'Bali, Indonesia',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Pulau dewata dengan pantai indah.',
            'rating' => 4.9,
        ]);

        Destination::create([
            'nama' => 'Tokyo Shibuya',
            'slug' => 'tokyo-shibuya',
            'lokasi' => 'Tokyo, Jepang',
            'wilayah' => 'internasional',
            'kategori' => 'kota',
            'deskripsi' => 'Metropolitan modern di Jepang.',
            'rating' => 4.8,
        ]);

        Livewire::actingAs($user)
            ->test(DestinationCatalog::class)
            ->assertSee('Pulau Bali')
            ->assertSee('Tokyo Shibuya')
            ->call('setWilayah', 'internasional')
            ->assertSee('Tokyo Shibuya')
            ->assertDontSee('Pulau Bali')
            ->call('resetFilters')
            ->set('search', 'Bali')
            ->assertSee('Pulau Bali')
            ->assertDontSee('Tokyo Shibuya')
            ->call('toggleFavorite', $bali->id)
            ->assertSee('berhasil ditambahkan ke favorit');

        $this->assertDatabaseHas('favorite_destinations', [
            'user_id' => $user->id,
            'destination_id' => $bali->id,
        ]);

        Livewire::actingAs($user)
            ->test(DestinationCatalog::class)
            ->call('toggleFavorite', $bali->id)
            ->assertSee('dihapus dari favorit');

        $this->assertSame(0, FavoriteDestination::where('user_id', $user->id)->count());
    }

    public function test_destination_catalog_redirects_guest_when_toggling_favorite(): void
    {
        $dest = Destination::create([
            'nama' => 'Gunung Bromo',
            'slug' => 'gunung-bromo',
            'lokasi' => 'Jawa Timur',
            'wilayah' => 'domestik',
            'kategori' => 'alam',
            'deskripsi' => 'Pemandangan matahari terbit.',
        ]);

        Livewire::test(DestinationCatalog::class)
            ->call('toggleFavorite', $dest->id)
            ->assertRedirectToRoute('login');

        $this->assertDatabaseCount('favorite_destinations', 0);
    }

    public function test_ai_trip_assistant_generates_validates_and_saves_trip_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(AiTripAssistant::class)
            ->set('destinasi', 'Lombok')
            ->set('durasi_hari', 20)
            ->set('tipe_liburan', 'invalid')
            ->call('generate')
            ->assertHasErrors(['durasi_hari', 'tipe_liburan']);

        $component = Livewire::actingAs($user)
            ->test(AiTripAssistant::class)
            ->call('selectDestination', 'Yogyakarta')
            ->assertSet('destinasi', 'Yogyakarta')
            ->set('durasi_hari', 2)
            ->set('jumlah_orang', 3)
            ->set('tipe_liburan', 'kuliner')
            ->set('anggaran', '3500000')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertDispatched('ai-plan-updated')
            ->assertSee('2 Hari di Yogyakarta');

        $component->call('savePlan')
            ->assertRedirect();

        $savedTrip = Trip::where('user_id', $user->id)
            ->where('destinasi', 'Yogyakarta')
            ->first();

        $this->assertNotNull($savedTrip);
        $this->assertGreaterThan(0, $savedTrip->itineraries()->count());
        $this->assertSame('pending', $savedTrip->itineraries()->first()->status);
    }

    public function test_ai_trip_assistant_saves_guest_draft_and_redirects_to_login(): void
    {
        Livewire::test(AiTripAssistant::class)
            ->set('destinasi', 'Bandung')
            ->set('durasi_hari', 2)
            ->set('tipe_liburan', 'santai')
            ->call('generate')
            ->call('savePlan')
            ->assertRedirectToRoute('login');

        $this->assertNotNull(session('ai_trip_draft'));
        $this->assertSame('Bandung', session('ai_trip_draft')['destinasi']);
    }

    public function test_trip_list_filters_searches_and_deletes_user_trip(): void
    {
        $user = User::factory()->create();
        $tripPlanned = Trip::factory()->create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Liburan Bali Seru',
            'destinasi' => 'Bali',
            'status' => 'planned',
        ]);
        Trip::factory()->create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Jelajah Tokyo',
            'destinasi' => 'Tokyo',
            'status' => 'completed',
        ]);

        Livewire::actingAs($user)
            ->test(TripList::class)
            ->assertSee('Liburan Bali Seru')
            ->assertSee('Jelajah Tokyo')
            ->call('setStatus', 'completed')
            ->assertSee('Jelajah Tokyo')
            ->assertDontSee('Liburan Bali Seru')
            ->call('resetFilters')
            ->set('search', 'Bali')
            ->assertSee('Liburan Bali Seru')
            ->assertDontSee('Jelajah Tokyo')
            ->call('deleteTrip', $tripPlanned->id)
            ->assertSee('berhasil dihapus');

        $this->assertModelMissing($tripPlanned);
    }

    public function test_trip_detail_manager_forbids_non_owner(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $trip = Trip::factory()->create(['user_id' => $owner->id]);

        Livewire::actingAs($stranger)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->assertForbidden();
    }

    public function test_trip_detail_manager_manages_share_itineraries_expenses_and_packing(): void
    {
        $user = User::factory()->create();
        $trip = Trip::create([
            'user_id' => $user->id,
            'nama_perjalanan' => 'Trip Livewire Lengkap',
            'destinasi' => 'Pulau Bali',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(7)->format('Y-m-d'),
            'anggaran' => 5000000,
            'status' => 'planned',
        ]);

        // Share toggle & regenerate
        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('toggleShare')
            ->assertSee('Link berbagi itinerary publik berhasil diaktifkan!');

        $trip->refresh();
        $this->assertTrue($trip->is_shared);
        $firstToken = $trip->share_token;
        $this->assertNotEmpty($firstToken);

        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('regenerateShareToken');

        $this->assertNotSame($firstToken, $trip->fresh()->share_token);

        // Itinerary validation, create, edit, toggle, delete
        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->set('itnHariKe', 10)
            ->set('itnKegiatan', 'Hari Melebihi Durasi')
            ->call('addItinerary')
            ->assertHasErrors(['itnHariKe']);

        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->set('itnHariKe', 1)
            ->set('itnWaktu', '09:00')
            ->set('itnKegiatan', 'Kunjungan Tanah Lot')
            ->set('itnLokasi', 'Tabanan')
            ->set('itnEstimasiBiaya', '75000')
            ->call('addItinerary')
            ->assertHasNoErrors()
            ->assertDispatched('trip-map-refresh')
            ->assertSee('Kunjungan Tanah Lot');

        $itinerary = Itinerary::where('trip_id', $trip->id)->firstOrFail();

        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('openEditItinerary', $itinerary->id)
            ->set('editItnKegiatan', 'Sunset Uluwatu')
            ->set('editItnStatus', 'completed')
            ->call('updateItinerary')
            ->assertHasNoErrors()
            ->call('toggleItinerary', $itinerary->id);

        $itinerary->refresh();
        $this->assertSame('Sunset Uluwatu', $itinerary->kegiatan);
        $this->assertSame('pending', $itinerary->status);

        // Expense create, edit, delete
        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('switchTab', 'expenses')
            ->set('expJudul', 'Tiket Pesawat')
            ->set('expNominal', '1500000')
            ->set('expKategori', 'transportasi')
            ->set('expTanggal', now()->format('Y-m-d'))
            ->call('addExpense')
            ->assertHasNoErrors()
            ->assertSee('Tiket Pesawat');

        $expense = Expense::where('trip_id', $trip->id)->firstOrFail();

        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('openEditExpense', $expense->id)
            ->set('editExpNominal', '1750000')
            ->call('updateExpense')
            ->assertHasNoErrors();

        $this->assertSame(1750000.0, (float) $expense->fresh()->nominal);

        // Packing create, toggle, edit, delete
        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('switchTab', 'packing')
            ->set('packNamaBarang', 'Kacamata Renang')
            ->set('packKategori', 'Perlengkapan Laut')
            ->set('packJumlah', 2)
            ->call('addPackingItem')
            ->assertHasNoErrors()
            ->assertSee('Perlengkapan Laut')
            ->assertSee('Kacamata Renang');

        $packing = PackingItem::where('trip_id', $trip->id)->firstOrFail();

        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('togglePackingItem', $packing->id)
            ->call('openEditPacking', $packing->id)
            ->set('editPackJumlah', 3)
            ->call('updatePackingItem')
            ->assertHasNoErrors();

        $packing->refresh();
        $this->assertTrue($packing->is_packed);
        $this->assertSame(3, $packing->jumlah);

        // Clean deletes
        Livewire::actingAs($user)
            ->test(TripDetailManager::class, ['trip' => $trip])
            ->call('deleteItinerary', $itinerary->id)
            ->call('deleteExpense', $expense->id)
            ->call('deletePackingItem', $packing->id);

        $this->assertModelMissing($itinerary);
        $this->assertModelMissing($expense);
        $this->assertModelMissing($packing);
    }

    public function test_admin_destination_manager_enforces_admin_and_manages_destinations(): void
    {
        Storage::fake('public');

        $regularUser = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($regularUser)
            ->test(DestinationManager::class)
            ->assertForbidden();

        $storedPhoto = UploadedFile::fake()->image('raja.jpg')->store('destinations', 'public');
        $dest = Destination::create([
            'nama' => 'Raja Ampat',
            'slug' => 'raja-ampat',
            'lokasi' => 'Papua Barat',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Surga bawah laut Indonesia.',
            'gambar' => $storedPhoto,
            'is_popular' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(DestinationManager::class)
            ->set('search', 'Raja')
            ->assertSee('Raja Ampat')
            ->call('togglePopular', $dest->id)
            ->assertSee('Populer');

        $this->assertTrue((bool) $dest->fresh()->is_popular);

        Livewire::actingAs($admin)
            ->test(DestinationManager::class)
            ->call('deleteDestination', $dest->id)
            ->assertSee('berhasil dihapus');

        $this->assertModelMissing($dest);
        Storage::disk('public')->assertMissing($storedPhoto);
    }

    public function test_admin_user_manager_enforces_admin_prevents_self_actions_and_manages_users(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false, 'name' => 'Traveler Biasa']);
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Super Admin']);
        $trip = Trip::factory()->create(['user_id' => $regularUser->id]);

        Livewire::actingAs($regularUser)
            ->test(UserManager::class)
            ->assertForbidden();

        // Self toggle & self delete rejected
        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('toggleAdmin', $admin->id)
            ->assertSee('Anda tidak dapat mengubah status role akun Anda sendiri.')
            ->call('deleteUser', $admin->id)
            ->assertSee('Anda tidak dapat menghapus akun Anda sendiri saat sedang login.');

        $this->assertTrue((bool) $admin->fresh()->is_admin);

        // Promote regular user, then delete regular user with cascade trips
        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->set('search', 'Traveler')
            ->assertSee('Traveler Biasa')
            ->call('toggleAdmin', $regularUser->id)
            ->assertSee('dijadikan Administrator');

        $this->assertTrue((bool) $regularUser->fresh()->is_admin);

        Livewire::actingAs($admin)
            ->test(UserManager::class)
            ->call('deleteUser', $regularUser->id)
            ->assertSee('berhasil dihapus');

        $this->assertModelMissing($regularUser);
        $this->assertModelMissing($trip);
    }
}
