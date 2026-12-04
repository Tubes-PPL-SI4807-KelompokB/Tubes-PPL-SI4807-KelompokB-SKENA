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
        // (int): beberapa driver database mengembalikan id sebagai string.
        return $portfolio->service !== null
            && (int) $portfolio->service->provider_id === (int) $user->id;
    }

    public function delete(User $user, Portfolio $portfolio): bool
    {
        return $this->update($user, $portfolio);
    }
}
