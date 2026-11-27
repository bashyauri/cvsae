<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Pages;

use App\Filament\Resources\ApplicationCorrectionRequests\ApplicationCorrectionRequestResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewApplicationCorrectionRequest extends ViewRecord
{
    protected static string $resource = ApplicationCorrectionRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
