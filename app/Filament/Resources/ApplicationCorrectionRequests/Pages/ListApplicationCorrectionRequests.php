<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Pages;

use App\Filament\Resources\ApplicationCorrectionRequests\ApplicationCorrectionRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListApplicationCorrectionRequests extends ListRecords
{
    protected static string $resource = ApplicationCorrectionRequestResource::class;
}
