<?php

namespace App\Http\Controllers\Admin\Traits;

use App\Models\Estate;
use App\Models\User;

trait AuthorizesForDetailedEstateInfo
{
    private function canViewDetailedInfo(User $user, Estate $estate): bool
    {
        if ($user->organization_id !== null && !$estate->belongsToOrganization((int) $user->organization_id)) {
            return false;
        }

        if ($user->can('View Estate')) {
            return true;
        }

        return ($user->organization_id !== null && $user->is_organization_admin)
            || ($estate->agent_id !== null && (int) $estate->agent_id === (int) $user->realtor_user_id);
    }
}
