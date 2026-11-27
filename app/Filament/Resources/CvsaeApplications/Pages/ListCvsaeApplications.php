<?php

namespace App\Filament\Resources\CvsaeApplications\Pages;

use App\Filament\Exports\CvsaeApplicationExporter;
use App\Filament\Resources\CvsaeApplications\CvsaeApplicationResource;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;

class ListCvsaeApplications extends ListRecords
{
    protected static string $resource = CvsaeApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->label('Export filtered report')
                ->modalHeading('Export candidate report')
                ->modalDescription('The export uses the report filters and search currently applied to the applications list. Choose the columns required for this report.')
                ->exporter(CvsaeApplicationExporter::class)
                ->authorize(fn (): bool => auth()->user()->can('ExportCvsaeApplications')),
        ];
    }
}
