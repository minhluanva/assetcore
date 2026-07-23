<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Handover;
use Illuminate\Auth\Access\HandlesAuthorization;

class HandoverPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_handover');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Handover $handover): bool
    {
        return $user->can('view_handover')
            || $handover->user_id === $user->id
            || $handover->admin_id === $user->id
            || $handover->transferor_id === $user->id
            || $handover->manager_id === $user->id
            || $handover->internal_control_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_handover');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Handover $handover): bool
    {
        return $user->can('update_handover');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Handover $handover): bool
    {
        return $user->can('delete_handover');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_handover');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Handover $handover): bool
    {
        return $user->can('force_delete_handover');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_handover');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Handover $handover): bool
    {
        return $user->can('restore_handover');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_handover');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Handover $handover): bool
    {
        return $user->can('replicate_handover');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_handover');
    }
}

