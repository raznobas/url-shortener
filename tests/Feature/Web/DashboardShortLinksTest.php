<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardShortLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_only_current_users_short_links(): void
    {
        $user = User::factory()->create();
        $ownLink = ShortLink::factory()->for($user)->create([
            'code' => 'Own123x',
            'original_url' => 'https://laravel.com/docs',
        ]);
        ShortLinkClick::factory()->for($ownLink)->count(2)->create();

        $otherLink = ShortLink::factory()->for(User::factory())->create([
            'code' => 'Oth123x',
            'original_url' => 'https://example.org/hidden',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Создать короткую ссылку')
            ->assertSee('Открыть статистику')
            ->assertSee($ownLink->code)
            ->assertSee('https://laravel.com/docs')
            ->assertSee('2')
            ->assertDontSee($otherLink->code)
            ->assertDontSee('https://example.org/hidden');
    }

    public function test_user_can_create_short_link_from_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('dashboard.short-links.store'), [
                'original_url' => 'https://laravel.com/docs/12.x',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Короткая ссылка создана.');

        $shortLink = ShortLink::query()
            ->whereBelongsTo($user)
            ->where('original_url', 'https://laravel.com/docs/12.x')
            ->firstOrFail();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{7}$/', $shortLink->code);
    }

    public function test_user_can_delete_own_short_link_from_dashboard(): void
    {
        $user = User::factory()->create();
        $shortLink = ShortLink::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('dashboard.short-links.destroy', $shortLink))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Короткая ссылка удалена.');

        $this->assertSoftDeleted('short_links', ['id' => $shortLink->id]);
    }

    public function test_user_cannot_delete_another_users_short_link_from_dashboard(): void
    {
        $user = User::factory()->create();
        $otherLink = ShortLink::factory()->for(User::factory())->create();

        $this->actingAs($user)
            ->delete(route('dashboard.short-links.destroy', $otherLink))
            ->assertForbidden();

        $this->assertNotSoftDeleted('short_links', ['id' => $otherLink->id]);
    }
}
