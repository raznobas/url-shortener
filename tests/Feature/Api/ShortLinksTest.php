<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShortLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_short_link(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/short-links', [
            'original_url' => 'https://laravel.com/docs',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.original_url', 'https://laravel.com/docs')
            ->assertJsonPath('data.clicks_count', 0);

        $code = $response->json('data.code');

        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{7}$/', $code);
        $this->assertDatabaseHas('short_links', [
            'user_id' => $user->id,
            'original_url' => 'https://laravel.com/docs',
            'code' => $code,
        ]);
    }

    public function test_guest_cannot_create_short_link(): void
    {
        $this->postJson('/api/short-links', [
            'original_url' => 'https://laravel.com/docs',
        ])->assertUnauthorized();
    }

    public function test_invalid_urls_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/short-links', [
            'original_url' => 'javascript:alert(1)',
        ])->assertUnprocessable();

        $this->postJson('/api/short-links', [
            'original_url' => 'data:text/html;base64,PGgxPkJvb208L2gxPg==',
        ])->assertUnprocessable();
    }

    public function test_links_to_current_application_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        config(['app.url' => 'http://short.test']);

        $this
            ->postJson('/api/short-links', [
                'original_url' => 'http://short.test/dashboard',
            ])
            ->assertUnprocessable();
    }

    public function test_original_url_is_trimmed_before_validation_and_storage(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/short-links', [
            'original_url' => '  https://laravel.com/docs  ',
        ])->assertCreated();

        $this->assertDatabaseHas('short_links', [
            'user_id' => $user->id,
            'original_url' => 'https://laravel.com/docs',
        ]);
    }

    public function test_user_sees_only_own_short_links(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownLink = ShortLink::factory()->for($user)->create();
        $otherLink = ShortLink::factory()->for($otherUser)->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/short-links');

        $response
            ->assertOk()
            ->assertJsonFragment(['id' => $ownLink->id])
            ->assertJsonMissing(['id' => $otherLink->id]);
    }

    public function test_user_cannot_view_or_delete_another_users_short_link(): void
    {
        $user = User::factory()->create();
        $otherLink = ShortLink::factory()->for(User::factory())->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/short-links/{$otherLink->id}")
            ->assertForbidden();

        $this->deleteJson("/api/short-links/{$otherLink->id}")
            ->assertForbidden();

        $this->assertNotSoftDeleted('short_links', ['id' => $otherLink->id]);
    }

    public function test_user_can_view_short_link_summary_without_loading_click_rows(): void
    {
        $user = User::factory()->create();
        $shortLink = ShortLink::factory()->for($user)->create();
        ShortLinkClick::factory()->for($shortLink)->count(2)->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/short-links/{$shortLink->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $shortLink->id)
            ->assertJsonPath('data.clicks_count', 2)
            ->assertJsonMissingPath('data.clicks');
    }

    public function test_user_can_view_paginated_click_statistics_for_own_short_link(): void
    {
        config(['short_links.clicks.per_page' => 2]);

        $user = User::factory()->create();
        $shortLink = ShortLink::factory()->for($user)->create();

        ShortLinkClick::factory()->for($shortLink)->create([
            'ip_address' => '203.0.113.1',
            'clicked_at' => now()->subMinutes(3),
        ]);
        ShortLinkClick::factory()->for($shortLink)->create([
            'ip_address' => '203.0.113.2',
            'clicked_at' => now()->subMinutes(2),
        ]);
        ShortLinkClick::factory()->for($shortLink)->create([
            'ip_address' => '203.0.113.3',
            'clicked_at' => now()->subMinute(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/short-links/{$shortLink->id}/clicks")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.ip_address', '203.0.113.3')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_user_cannot_view_another_users_click_statistics(): void
    {
        $user = User::factory()->create();
        $otherLink = ShortLink::factory()->for(User::factory())->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/short-links/{$otherLink->id}/clicks")
            ->assertForbidden();
    }

    public function test_user_can_soft_delete_own_short_link(): void
    {
        $user = User::factory()->create();
        $shortLink = ShortLink::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/short-links/{$shortLink->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('short_links', ['id' => $shortLink->id]);
    }
}
