<?php

namespace Tests\Unit;

use App\Models\Destination;
use App\Models\Expense;
use App\Models\Itinerary;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_destination_fallback_coordinates_and_image_url_resolution(): void
    {
        $tokyo = new Destination(['nama' => 'Tokyo & Kyoto, Jepang', 'slug' => 'tokyo-kyoto-jepang']);
        $this->assertEquals(35.6762, $tokyo->display_latitude);
        $this->assertEquals(139.6503, $tokyo->display_longitude);

        $seoul = new Destination(['nama' => 'Seoul', 'slug' => 'seoul-nami-korea']);
        $this->assertEquals(37.5665, $seoul->display_latitude);
        $this->assertEquals(126.9780, $seoul->display_longitude);

        $swiss = new Destination(['nama' => 'Swiss', 'slug' => 'swiss-alpen-zermatt']);
        $this->assertEquals(46.0207, $swiss->display_latitude);
        $this->assertEquals(7.7491, $swiss->display_longitude);

        $custom = new Destination(['nama' => 'Custom', 'slug' => 'custom', 'latitude' => -1.2345, 'longitude' => 116.789]);
        $this->assertEquals(-1.2345, $custom->display_latitude);
        $this->assertEquals(116.789, $custom->display_longitude);

        $uploaded = new Destination(['gambar' => 'destinations/photo.jpg']);
        $this->assertStringContainsString('/storage/destinations/photo.jpg', $uploaded->image_url);

        $external = new Destination(['gambar' => 'https://example.com/pic.jpg']);
        $this->assertEquals('https://example.com/pic.jpg', $external->image_url);

        $fallback = new Destination(['gambar' => null]);
        $this->assertStringEndsWith('/images/lombok.jpg', $fallback->image_url);
    }

    public function test_trip_cost_and_expense_totals_work_with_and_without_eager_loading(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create(['user_id' => $user->id]);

        Itinerary::create([
            'trip_id' => $trip->id,
            'hari_ke' => 1,
            'kegiatan' => 'Tiket Masuk',
            'estimasi_biaya' => 150000,
            'status' => 'pending',
        ]);
        Itinerary::create([
            'trip_id' => $trip->id,
            'hari_ke' => 1,
            'kegiatan' => 'Makan Siang',
            'estimasi_biaya' => 85000,
            'status' => 'pending',
        ]);

        Expense::create([
            'trip_id' => $trip->id,
            'user_id' => $user->id,
            'judul' => 'Hotel',
            'nominal' => 500000,
            'kategori' => 'akomodasi',
        ]);

        // Unloaded relations path
        $freshTrip = Trip::findOrFail($trip->id);
        $this->assertEquals(235000.0, $freshTrip->totalItineraryCost());
        $this->assertEquals(500000.0, $freshTrip->totalActualExpense());

        // Eager-loaded relations path
        $loadedTrip = Trip::with(['itineraries', 'expenses'])->findOrFail($trip->id);
        $this->assertEquals(235000.0, $loadedTrip->totalItineraryCost());
        $this->assertEquals(500000.0, $loadedTrip->totalActualExpense());
    }
}
