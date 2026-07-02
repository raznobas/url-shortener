<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;

class ShortLinkPolicy
{
    /**
     * Determine whether the user can view any short links.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the short link.
     */
    public function view(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->id;
    }

    /**
     * Determine whether the user can create short links.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the short link.
     */
    public function update(User $user, ShortLink $shortLink): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the short link.
     */
    public function delete(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->id;
    }

    /**
     * Determine whether the user can restore the short link.
     */
    public function restore(User $user, ShortLink $shortLink): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the short link.
     */
    public function forceDelete(User $user, ShortLink $shortLink): bool
    {
        return false;
    }
}
