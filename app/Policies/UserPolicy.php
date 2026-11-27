<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\User\Services\AccessControlService;

class UserPolicy
{
    public function toggleStatus(User $actor, User $target): bool
    {
        if (! AccessControlService::can($actor, 'users.manage')) {
            return false;
        }

        if ($actor->id === $target->id) {
            return false;
        }

        if (! $actor->is_super_admin && (int) $actor->tenant_id !== (int) $target->tenant_id) {
            return false;
        }

        return static::roleRank($actor) > static::roleRank($target);
    }

    public static function roleRank(User $user): int
    {
        if ($user->is_super_admin) {
            return 100;
        }

        $rankMap = [
            'super-admin' => 100,
            'tenant-owner' => 90,
            'tenant-admin' => 80,
            'supervisor' => 70,
            'apoteker' => 50,
            'kasir' => 30,
        ];

        $maxRank = 10;
        foreach ($user->roles as $role) {
            $maxRank = max($maxRank, $rankMap[$role->slug] ?? 40);
        }

        return $maxRank;
    }
}
