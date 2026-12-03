<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ?User $account = null): bool
    {
        return $user->can('View User') && ($account === null || $user->organization_id === null
            || ($account->organization_id !== null && (int) $account->organization_id === (int) $user->organization_id));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->organization_id === null && $user->can('Create User');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->organization_id === null && $user->can('Edit User');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user): bool
    {
        return $user->organization_id === null && $user->can('Delete User');
    }
}
