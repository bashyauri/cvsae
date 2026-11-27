<?php

namespace App\Filament\Resources\CvsaeApplications\Pages;

use App\Filament\Resources\CvsaeApplications\CvsaeApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCvsaeApplication extends EditRecord
{
    protected static string $resource = CvsaeApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
