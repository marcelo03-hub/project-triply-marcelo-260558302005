<?php

namespace Tests\Feature;

use App\Livewire\TripDetailManager;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HeadingOrderAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinasi_catalog_has_valid_heading_order_when_populated_and_empty(): void
    {
        Destination::create([
            'nama' => 'Pulau Bali',
            'slug' => 'pulau-bali',
            'lokasi' => 'Bali, Indonesia',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Destinasi pantai unggulan.',
        ]);

        $populated = $this->get(route('destinasi'));
        $populated->assertOk();
        $this->assertValidHeadingOrder($populated->getContent(), '/destinasi (populated)');
        $this->assertStringNotContainsString('<h3', $populated->getContent());

        $empty = $this->get(route('destinasi', ['q' => 'destinasi-tidak-ditemukan-xyz']));
        $empty->assertOk();
        $this->assertValidHeadingOrder($empty->getContent(), '/destinasi (empty)');
        $this->assertStringNotContainsString('<h3', $empty->getContent());
    }

    public function test_destination_detail_and_map_popup_have_valid_heading_order(): void
    {
        $destination = Destination::create([
            'nama' => 'Pulau Lombok',
            'slug' => 'pulau-lombok',
            'lokasi' => 'NTB, Indonesia',
            'wilayah' => 'domestik',
            'kategori' => 'pantai',
            'deskripsi' => 'Keindahan pantai dan Gunung Rinjani.',
            'highlight' => 'Gili Trawangan, Pantai Pink',
            'tips' => 'Gunakan tabir surya.',
        ]);

        $response = $this->get(route('destinasi.show', $destination));

        $response->assertOk();
        $this->assertValidHeadingOrder($response->getContent(), '/destinasi/{slug}');
        $this->assertStringContainsString("document.createElement('h3')", $response->getContent());
        $this->assertStringNotContainsString("document.createElement('h4')", $response->getContent());
    }

    public function test_admin_destination_create_and_edit_pages_have_valid_heading_order(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $destination = Destination::create([
            'nama' => 'Yogyakarta',
            'slug' => 'yogyakarta',
            'lokasi' => 'DIY, Indonesia',
            'wilayah' => 'domestik',
            'kategori' => 'budaya',
            'deskripsi' => 'Kota budaya dan kuliner.',
        ]);

        $createResponse = $this->actingAs($admin)->get(route('admin.destinations.create'));
        $createResponse->assertOk();
        $this->assertValidHeadingOrder($createResponse->getContent(), '/admin/destinations/create');

        $editResponse = $this->actingAs($admin)->get(route('admin.destinations.edit', $destination));
        $editResponse->assertOk();
        $this->assertValidHeadingOrder($editResponse->getContent(), '/admin/destinations/{id}/edit');
    }

    public function test_trip_detail_tabs_and_map_popups_have_valid_heading_order(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create(['user_id' => $user->id]);

        $pageResponse = $this->actingAs($user)->get(route('trips.show', $trip));
        $pageResponse->assertOk();
        $this->assertStringNotContainsString("document.createElement('h4')", $pageResponse->getContent());

        foreach (['itinerary', 'expenses', 'packing', 'map'] as $tab) {
            $html = Livewire::actingAs($user)
                ->test(TripDetailManager::class, ['trip' => $trip])
                ->call('switchTab', $tab)
                ->html();

            $visibleHtml = $this->stripHiddenTabPanels($html, $tab);
            $this->assertValidHeadingOrder($visibleHtml, '/trips/{trip} tab='.$tab);
        }
    }

    public function test_core_public_and_authenticated_pages_have_valid_heading_order(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $trip = Trip::factory()->create([
            'user_id' => $user->id,
            'is_shared' => true,
            'share_token' => 'ValidShareToken12345',
        ]);

        $pages = [
            '/' => $this->get(route('home')),
            '/ai' => $this->get(route('ai.index')),
            '/login' => $this->get(route('login')),
            '/register' => $this->get(route('register')),
            '/forgot-password' => $this->get(route('password.request')),
            '/share/{token}' => $this->get(route('trips.shared', $trip->share_token)),
            '/favorit' => $this->actingAs($user)->get(route('favorites.index')),
            '/jadwal' => $this->actingAs($user)->get(route('jadwal')),
            '/anggaran' => $this->actingAs($user)->get(route('anggaran')),
            '/trips' => $this->actingAs($user)->get(route('trips.index')),
            '/trips/create' => $this->actingAs($user)->get(route('trips.create')),
            '/trips/{trip}/edit' => $this->actingAs($user)->get(route('trips.edit', $trip)),
            '/profil' => $this->actingAs($user)->get(route('profile.edit')),
            '/admin/destinations' => $this->actingAs($admin)->get(route('admin.destinations.index')),
            '/admin/users' => $this->actingAs($admin)->get(route('admin.users.index')),
        ];

        foreach ($pages as $label => $response) {
            $response->assertOk();
            $this->assertValidHeadingOrder($response->getContent(), $label);
        }
    }

    /**
     * Remove inactive tab panels (marked with Tailwind's hidden class) so heading order
     * is evaluated against the visible DOM just as axe-core does in a browser.
     */
    private function stripHiddenTabPanels(string $html, string $activeTab): string
    {
        $tabs = ['itinerary', 'expenses', 'packing', 'map'];

        foreach ($tabs as $tab) {
            if ($tab === $activeTab) {
                continue;
            }

            $pattern = '/<div\s+id="tabContent-'.preg_quote($tab, '/').'"[^>]*>.*?(?=(?:<!--\s*TAB|\s*<!--\s*MODAL|\s*<script|\z))/s';
            $html = (string) preg_replace($pattern, '', $html);
        }

        return $html;
    }

    /**
     * Assert WCAG 2.1 heading-order compliance: headings start at h1 and never skip levels.
     */
    private function assertValidHeadingOrder(string $html, string $context): void
    {
        $cleanHtml = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        preg_match_all('/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $cleanHtml, $matches, PREG_SET_ORDER);

        $this->assertNotEmpty($matches, "Expected at least one heading on {$context}.");

        $previousLevel = 0;

        foreach ($matches as $match) {
            $level = (int) $match[1];
            $text = trim(preg_replace('/\s+/', ' ', strip_tags($match[2])) ?? '');

            if ($previousLevel === 0) {
                $this->assertSame(1, $level, "First heading on {$context} must be h1, got h{$level} ({$text}).");
            } else {
                $this->assertLessThanOrEqual(
                    $previousLevel + 1,
                    $level,
                    "Invalid heading level jump on {$context}: h{$previousLevel} -> h{$level} ({$text})."
                );
            }

            $previousLevel = $level;
        }
    }
}
