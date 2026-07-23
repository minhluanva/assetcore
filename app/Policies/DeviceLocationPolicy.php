<?php

namespace App\Policies;

use App\Models\User;
use App\Models\DeviceLocation;
use Illuminate\Auth\Access\HandlesAuthorization;

class DeviceLocationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_device::location');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('view_device::location');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_device::location');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('update_device::location');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('delete_device::location');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_device::location');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('force_delete_device::location');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_device::location');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('restore_device::location');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_device::location');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DeviceLocation $deviceLocation): bool
    {
        return $user->can('replicate_device::location');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_device::location');
    }
}
