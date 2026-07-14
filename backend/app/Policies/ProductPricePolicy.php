<?php

namespace App\Policies;

use App\Models\ProductPrice;
use App\Models\User;

class ProductPricePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_product_price');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ProductPrice $productPrice): bool
    {
        return $user->can('view_product_price');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_product_price');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ProductPrice $productPrice): bool
    {
        return $user->can('edit_product_price');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProductPrice $productPrice): bool
    {
        return $user->can('delete_product_price');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ProductPrice $productPrice): bool
    {
        return $user->can('delete_product_price');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ProductPrice $productPrice): bool
    {
        return $user->can('delete_product_price');
    }
}
