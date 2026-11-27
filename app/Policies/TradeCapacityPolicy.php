<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TradeCapacity;
use Illuminate\Auth\Access\HandlesAuthorization;

class TradeCapacityPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TradeCapacity');
    }

    public function view(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('View:TradeCapacity');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TradeCapacity');
    }

    public function update(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('Update:TradeCapacity');
    }

    public function delete(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('Delete:TradeCapacity');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TradeCapacity');
    }

    public function restore(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('Restore:TradeCapacity');
    }

    public function forceDelete(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('ForceDelete:TradeCapacity');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TradeCapacity');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TradeCapacity');
    }

    public function replicate(AuthUser $authUser, TradeCapacity $tradeCapacity): bool
    {
        return $authUser->can('Replicate:TradeCapacity');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TradeCapacity');
    }

}