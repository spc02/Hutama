<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Sales\Models\CashierShift;
use App\Modules\User\Services\AccessControlService;

class CashierShiftPolicy
{
    public function close(User $user, CashierShift $shift): bool
    {
        if ($shift->status !== 'open') {
            return false;
        }

        if (! $user->is_super_admin && (int) $user->tenant_id !== (int) $shift->tenant_id) {
            return false;
        }

        if (! AccessControlService::can($user, 'sales.shifts')) {
            return false;
        }

        if ((int) $shift->user_id === (int) $user->id) {
            return true;
        }

        return $user->is_super_admin || $user->hasRole(['super-admin', 'tenant-owner', 'tenant-admin', 'supervisor']);
    }
}
