<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Impuesto;
use Illuminate\Auth\Access\HandlesAuthorization;

class ImpuestoPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_impuesto');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Impuesto $impuesto): bool
    {
        return $user->can('view_impuesto');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_impuesto');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Impuesto $impuesto): bool
    {
        return $user->can('update_impuesto');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Impuesto $impuesto): bool
    {
        return $user->can('delete_impuesto');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_impuesto');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Impuesto $impuesto): bool
    {
        return $user->can('force_delete_impuesto');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_impuesto');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Impuesto $impuesto): bool
    {
        return $user->can('restore_impuesto');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_impuesto');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Impuesto $impuesto): bool
    {
        return $user->can('replicate_impuesto');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_impuesto');
    }
}
