<?php

namespace App\Policies;

use App\Models\Portfolio;
use App\Models\User;

/**
 * PBI-06 — hanya pemilik jasa terkait yang boleh mengubah, menyembunyikan,
 * atau menghapus portofolio.
 */
class PortfolioPolicy
{
    public function update(User $user, Portfolio $portfolio): bool
    {
        return $portfolio->service?->provider_id === $user->id;
    }

    public function delete(User $user, Portfolio $portfolio): bool
    {
        return $this->update($user, $portfolio);
    }
}
