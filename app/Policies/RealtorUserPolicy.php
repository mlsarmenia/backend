<?php

namespace App\Policies;

use App\Models\RealtorUser;
use App\Models\User;

class RealtorUserPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ?RealtorUser $professional = null): bool
    {
        return $user->can('View Professional')
            && ($professional === null || $user->organization_id === null
                || $professional->belongsToOrganization((int) $user->organization_id));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('Create Professional');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ?RealtorUser $professional = null): bool
    {
        return $user->can('Edit Professional')
            && ($professional === null || $user->organization_id === null
                || $professional->belongsToOrganization((int) $user->organization_id));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ?RealtorUser $professional = null): bool
    {
        return $user->can('Delete Professional')
            && ($professional === null || $user->organization_id === null
                || $professional->belongsToOrganization((int) $user->organization_id));
    }
}
