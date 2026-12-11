<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminDestinationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Models\Destination;
use App\Models\Expense;
use App\Models\Itinerary;
use App\Models\PackingItem;
use App\Models\Trip;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TripChildPoliciesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: class-string}>
     */
    public static function childModelProvider(): array
    {
        return [
            'expense' => [Expense::class],
            'packing item' => [PackingItem::class],
            'itinerary' => [Itinerary::class],
        ];
    }

    /**
     * @param  class-string  $modelClass
     */
    #[DataProvider('childModelProvider')]
    public function test_create_policy_enforces_trip_ownership(string $modelClass): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $trip = Trip::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('create', [$modelClass, $trip]));
        $this->assertFalse(Gate::forUser($stranger)->allows('create', [$modelClass, $trip]));
    }

    public function test_admin_controllers_declare_auth_and_admin_middleware(): void
    {
        $this->assertSame(['auth', 'admin'], AdminDestinationController::middleware());
        $this->assertSame(['auth', 'admin'], AdminUserController::middleware());
    }

    public function test_app_service_provider_forces_https_in_production_and_when_app_url_is_https(): void
    {
        $originalUrl = config('app.url');
        $originalEnv = $this->app->environment();

        try {
            config(['app.url' => 'http://example.com']);
            $this->app->detectEnvironment(fn (): string => 'production');
            (new AppServiceProvider($this->app))->boot();
            $this->assertStringStartsWith('https://', url('/destinasi'));

            URL::forceScheme(null);
            config(['app.url' => 'https://staging.example.com']);
            $this->app->detectEnvironment(fn (): string => 'staging');
            (new AppServiceProvider($this->app))->boot();
            $this->assertStringStartsWith('https://', url('/destinasi'));
        } finally {
            URL::forceScheme(null);
            config(['app.url' => $originalUrl]);
            $this->app->detectEnvironment(fn (): string => $originalEnv);
        }
    }

    public function test_map_pages_load_self_hosted_leaflet_assets_without_external_unpkg_cdn(): void
    {
        $this->assertFileExists(public_path('vendor/leaflet/leaflet.css'));
        $this->assertFileExists(public_path('vendor/leaflet/leaflet.js'));

        $user = User::factory()->create();
        $destination = Destination::create([
            'nama' => 'Candi Borobudur',
            'slug' => 'candi-borobudur',
            'lokasi' => 'Magelang, Jawa Tengah',
            'wilayah' => 'domestik',
            'kategori' => 'budaya',
            'deskripsi' => 'Candi Buddha terbesar di dunia.',
        ]);
        $trip = Trip::factory()->create([
            'user_id' => $user->id,
            'is_shared' => true,
            'share_token' => 'SelfHostedLeafletToken99',
        ]);

        foreach ([
            $this->get(route('destinasi.show', $destination)),
            $this->actingAs($user)->get(route('trips.show', $trip)),
            $this->get(route('trips.shared', $trip->share_token)),
        ] as $response) {
            $response->assertOk();
            $response->assertSee('/vendor/leaflet/leaflet.css', false);
            $response->assertSee('/vendor/leaflet/leaflet.js', false);
            $response->assertDontSee('unpkg.com', false);
        }
    }
}
