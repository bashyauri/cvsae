<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ApplicationCorrectionRequest;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ApplicationCorrectionRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ApplicationCorrectionRequest');
    }

    public function view(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('View:ApplicationCorrectionRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ApplicationCorrectionRequest');
    }

    public function update(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('Update:ApplicationCorrectionRequest');
    }

    public function delete(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('Delete:ApplicationCorrectionRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ApplicationCorrectionRequest');
    }

    public function restore(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('Restore:ApplicationCorrectionRequest');
    }

    public function forceDelete(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('ForceDelete:ApplicationCorrectionRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ApplicationCorrectionRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ApplicationCorrectionRequest');
    }

    public function replicate(AuthUser $authUser, ApplicationCorrectionRequest $applicationCorrectionRequest): bool
    {
        return $authUser->can('Replicate:ApplicationCorrectionRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ApplicationCorrectionRequest');
    }
}
