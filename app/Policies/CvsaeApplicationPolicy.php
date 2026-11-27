<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CvsaeApplication;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CvsaeApplicationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CvsaeApplication');
    }

    public function view(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('View:CvsaeApplication');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CvsaeApplication');
    }

    public function update(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('Update:CvsaeApplication');
    }

    public function delete(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('Delete:CvsaeApplication');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CvsaeApplication');
    }

    public function restore(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('Restore:CvsaeApplication');
    }

    public function forceDelete(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('ForceDelete:CvsaeApplication');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CvsaeApplication');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CvsaeApplication');
    }

    public function replicate(AuthUser $authUser, CvsaeApplication $cvsaeApplication): bool
    {
        return $authUser->can('Replicate:CvsaeApplication');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CvsaeApplication');
    }
}
