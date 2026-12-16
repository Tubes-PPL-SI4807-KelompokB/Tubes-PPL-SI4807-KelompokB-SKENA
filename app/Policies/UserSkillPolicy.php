<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserSkill;

/**
 * PBI-02 Manajemen Skill — hanya pemilik yang boleh mengubah, menandai
 * unggulan, atau menghapus skillnya sendiri.
 */
class UserSkillPolicy
{
    public function update(User $user, UserSkill $userSkill): bool
    {
        return $user->id === $userSkill->user_id;
    }

    public function delete(User $user, UserSkill $userSkill): bool
    {
        return $user->id === $userSkill->user_id;
    }
}
