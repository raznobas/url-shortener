<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\ShortLinkResource;
use App\Filament\Resources\ShortLinkResource\Pages\CreateShortLink;
use App\Filament\Resources\ShortLinkResource\Pages\ViewShortLink;
use App\Filament\Resources\ShortLinkResource\RelationManagers\ClicksRelationManager;
use App\Filament\Widgets\ShortLinksStats;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionClass;
use Tests\TestCase;

class ShortLinkResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_links_index_shows_only_current_users_links(): void
    {
        $user = User::factory()->create();
        $ownLink = ShortLink::factory()->for($user)->create([
            'code' => 'Own123x',
        ]);
        $otherLink = ShortLink::factory()->for(User::factory())->create([
            'code' => 'Oth123x',
        ]);

        $this->actingAs($user)
            ->get(ShortLinkResource::getUrl('index'))
            ->assertOk()
            ->assertSee($ownLink->code)
            ->assertDontSee($otherLink->code);
    }

    public function test_short_link_can_be_created_from_filament_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm([
                'original_url' => 'https://laravel.com/docs',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('short_links', [
            'user_id' => $user->id,
            'original_url' => 'https://laravel.com/docs',
        ]);

        $this->assertMatchesRegularExpression(
            '/^[A-Za-z0-9]{7}$/',
            ShortLink::query()->whereBelongsTo($user)->firstOrFail()->code,
        );
    }

    public function test_filament_resource_rejects_links_to_current_application(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateShortLink::class)
            ->fillForm([
                'original_url' => 'http://localhost/dashboard',
            ])
            ->call('create')
            ->assertHasFormErrors(['original_url']);
    }

    public function test_user_cannot_open_another_users_short_link_in_filament(): void
    {
        $user = User::factory()->create();
        $otherLink = ShortLink::factory()->for(User::factory())->create();

        $this->actingAs($user)
            ->get(ShortLinkResource::getUrl('view', ['record' => $otherLink]))
            ->assertNotFound();
    }

    public function test_filament_view_shows_click_details_for_owned_short_link(): void
    {
        $user = User::factory()->create();
        $shortLink = ShortLink::factory()->for($user)->create();

        ShortLinkClick::factory()->for($shortLink)->create([
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Feature Test Browser',
            'referer' => 'https://example.com/source',
        ]);

        $this->actingAs($user);

        Livewire::test(ClicksRelationManager::class, [
            'ownerRecord' => $shortLink,
            'pageClass' => ViewShortLink::class,
        ])
            ->assertSee('203.0.113.10')
            ->assertSee('Feature Test Browser')
            ->assertSee('https://example.com/source');
    }

    public function test_short_links_stats_widget_counts_only_current_users_links(): void
    {
        $user = User::factory()->create();
        $ownLink = ShortLink::factory()->for($user)->create();
        $anotherOwnLink = ShortLink::factory()->for($user)->create();
        $otherLink = ShortLink::factory()->for(User::factory())->create();

        ShortLinkClick::factory()->for($ownLink)->count(2)->create([
            'clicked_at' => now()->subHours(2),
        ]);
        ShortLinkClick::factory()->for($anotherOwnLink)->create([
            'clicked_at' => now()->subDays(2),
        ]);
        ShortLinkClick::factory()->for($otherLink)->count(5)->create([
            'clicked_at' => now()->subHour(),
        ]);

        $this->actingAs($user);

        $method = (new ReflectionClass(ShortLinksStats::class))->getMethod('getStats');
        $stats = $method->invoke(new ShortLinksStats);

        $this->assertSame('2', $stats[0]->getValue());
        $this->assertSame('3', $stats[1]->getValue());
        $this->assertSame('2', $stats[2]->getValue());
    }
}
