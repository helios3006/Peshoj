<?php

namespace App\Policies;

use App\Models\StoreRegistration;
use App\Models\User;

class StoreRegistrationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_store_registration');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StoreRegistration $storeRegistration): bool
    {
        return $user->can('view_store_registration');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_store_registration');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StoreRegistration $storeRegistration): bool
    {
        return $user->can('edit_store_registration');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, StoreRegistration $storeRegistration): bool
    {
        return $user->can('delete_store_registration');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, StoreRegistration $storeRegistration): bool
    {
        return $user->can('delete_store_registration');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, StoreRegistration $storeRegistration): bool
    {
        return $user->can('delete_store_registration');
    }
}
