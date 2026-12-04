<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

/**
 * PBI-16 — hanya penulis ulasan yang boleh mengubah atau menghapus ulasannya.
 */
class ReviewPolicy
{
    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->reviewer_id;
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->reviewer_id;
    }
}
