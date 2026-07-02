<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShortLinkClick>
 */
class ShortLinkClickFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<ShortLinkClick>
     */
    protected $model = ShortLinkClick::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'short_link_id' => ShortLink::factory(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'referer' => fake()->optional()->url(),
            'clicked_at' => now(),
        ];
    }
}
