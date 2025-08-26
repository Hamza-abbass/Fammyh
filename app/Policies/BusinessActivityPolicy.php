<?php

namespace App\Policies;

use App\Models\BusinessActivity;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BusinessActivityPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('read-activities');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('read-activities');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create-activities');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('update-activities');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('delete-activities');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function deleteP(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('delete-activities');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('update-activities');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, BusinessActivity $businessActivity): bool
    {
        return $user->can('delete-activities');
    }
}
