<?php

namespace App\Policies;

use App\Models\Estate;
use App\Models\User;

class EstatePolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ?Estate $estate = null): bool
    {
        return $this->browseBrokerCatalog($user) || $this->viewInternal($user, $estate);
    }

    public function browseBrokerCatalog(User $user): bool
    {
        return (bool) $user->is_organization_admin;
    }

    public function viewInternal(User $user, ?Estate $estate = null): bool
    {
        if ($user->organization_id === null) {
            return $user->can('View Estate');
        }

        return $estate === null || $estate->belongsToOrganization((int) $user->organization_id);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return ($user->organization_id !== null && $user->is_organization_admin) || $user->can('Create Estate');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Estate $estate): bool
    {
        if ($user->organization_id !== null && !$estate->belongsToOrganization((int) $user->organization_id)) {
            return false;
        }

        return ($user->organization_id !== null && $user->is_organization_admin) || $user->can('Edit Estate');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Estate $estate): bool
    {
        if ($user->organization_id !== null && !$estate->belongsToOrganization((int) $user->organization_id)) {
            return false;
        }

        return ($user->organization_id !== null && $user->is_organization_admin) || $user->can('Delete Estate');
    }
}
