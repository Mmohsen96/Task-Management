<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Task $task): bool
    {
        return $user->role === 'manager' || $task->assigned_user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === 'manager';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->role === 'manager';
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $user->role === 'manager' || $task->assigned_user_id === $user->id;
    }

    /**
     * Determine whether the user can assign the model.
     */
    public function assign(User $user)
    {
        return $user->role === 'manager';
    }

    /**
     * Determine whether the user can restore the model.
     */
    /* public function restore(User $user, Task $task): bool
    {
        //
    } */

    /**
     * Determine whether the user can permanently delete the model.
     */
    /* public function forceDelete(User $user, Task $task): bool
    {
        //
    } */
}
