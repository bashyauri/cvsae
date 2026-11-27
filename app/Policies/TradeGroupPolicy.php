<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TradeGroup;
use Illuminate\Auth\Access\HandlesAuthorization;

class TradeGroupPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TradeGroup');
    }

    public function view(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('View:TradeGroup');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TradeGroup');
    }

    public function update(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('Update:TradeGroup');
    }

    public function delete(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('Delete:TradeGroup');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TradeGroup');
    }

    public function restore(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('Restore:TradeGroup');
    }

    public function forceDelete(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('ForceDelete:TradeGroup');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TradeGroup');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TradeGroup');
    }

    public function replicate(AuthUser $authUser, TradeGroup $tradeGroup): bool
    {
        return $authUser->can('Replicate:TradeGroup');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TradeGroup');
    }

}