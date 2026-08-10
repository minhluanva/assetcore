<?php

namespace App\Policies;

use App\Models\User;
use App\Models\NetworkInfrastructure;
use Illuminate\Auth\Access\HandlesAuthorization;

class NetworkInfrastructurePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_wifi::access::point') 
            || $user->can('view_any_camera')
            || $user->can('view_any_printer')
            || $user->can('view_any_projector');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('view_camera');
        }
        if ($networkInfrastructure->category === 'printer') {
            return $user->can('view_printer');
        }
        if ($networkInfrastructure->category === 'projector') {
            return $user->can('view_projector');
        }
        return $user->can('view_wifi::access::point');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_wifi::access::point') 
            || $user->can('create_camera')
            || $user->can('create_printer')
            || $user->can('create_projector');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('update_camera');
        }
        if ($networkInfrastructure->category === 'printer') {
            return $user->can('update_printer');
        }
        if ($networkInfrastructure->category === 'projector') {
            return $user->can('update_projector');
        }
        return $user->can('update_wifi::access::point');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('delete_camera');
        }
        if ($networkInfrastructure->category === 'printer') {
            return $user->can('delete_printer');
        }
        if ($networkInfrastructure->category === 'projector') {
            return $user->can('delete_projector');
        }
        return $user->can('delete_wifi::access::point');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_wifi::access::point') 
            || $user->can('delete_any_camera')
            || $user->can('delete_any_printer')
            || $user->can('delete_any_projector');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('force_delete_camera');
        }
        return $user->can('force_delete_wifi::access::point');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_wifi::access::point') || $user->can('force_delete_any_camera');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('restore_camera');
        }
        return $user->can('restore_wifi::access::point');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_wifi::access::point') || $user->can('restore_any_camera');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, NetworkInfrastructure $networkInfrastructure): bool
    {
        if ($networkInfrastructure->category === 'camera') {
            return $user->can('replicate_camera');
        }
        return $user->can('replicate_wifi::access::point');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_wifi::access::point') || $user->can('reorder_camera');
    }
}
