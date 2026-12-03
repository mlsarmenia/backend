<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ?Message $message = null): bool
    {
        return $user->can('View Message') && $this->isInScope($user, $message);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('Create Message');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ?Message $message = null): bool
    {
        return $user->can('Edit Message') && $this->isInScope($user, $message);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ?Message $message = null): bool
    {
        return $user->can('Delete Message') && $this->isInScope($user, $message);
    }

    private function isInScope(User $user, ?Message $message): bool
    {
        return $message === null || $user->organization_id === null
            || $message->belongsToOrganization((int) $user->organization_id);
    }
}
