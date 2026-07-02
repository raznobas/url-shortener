<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(ShortLinkFactory::class)]
class ShortLink extends Model
{
    /** @use HasFactory<ShortLinkFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'original_url',
        'code',
    ];

    /**
     * Get the user that owns the short link.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the clicks recorded for the short link.
     *
     * @return HasMany<ShortLinkClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(ShortLinkClick::class);
    }

    /**
     * Scope a query to records owned by the given user.
     *
     * @param  Builder<ShortLink>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /**
     * Scope a query to include click counts.
     *
     * @param  Builder<ShortLink>  $query
     */
    public function scopeWithClicksCount(Builder $query): Builder
    {
        return $query->withCount('clicks');
    }

    /**
     * Get the public short URL.
     */
    public function getShortUrlAttribute(): string
    {
        return url($this->code);
    }
}
