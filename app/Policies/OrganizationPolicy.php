<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ?Organization $organization = null): bool
    {
        return $user->can('View Organization') && ($organization === null || $user->organization_id === null
            || (int) $organization->getKey() === (int) $user->organization_id);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->organization_id === null && $user->can('Create Organization');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->organization_id === null && $user->can('Edit Organization');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user): bool
    {
        return $user->organization_id === null && $user->can('Delete Organization');
    }
}
