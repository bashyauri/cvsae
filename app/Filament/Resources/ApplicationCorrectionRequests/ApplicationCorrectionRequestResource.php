<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests;

use App\Filament\Resources\ApplicationCorrectionRequests\Pages\EditApplicationCorrectionRequest;
use App\Filament\Resources\ApplicationCorrectionRequests\Pages\ListApplicationCorrectionRequests;
use App\Filament\Resources\ApplicationCorrectionRequests\Pages\ViewApplicationCorrectionRequest;
use App\Filament\Resources\ApplicationCorrectionRequests\Schemas\ApplicationCorrectionRequestForm;
use App\Filament\Resources\ApplicationCorrectionRequests\Schemas\ApplicationCorrectionRequestInfolist;
use App\Filament\Resources\ApplicationCorrectionRequests\Tables\ApplicationCorrectionRequestsTable;
use App\Models\ApplicationCorrectionRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ApplicationCorrectionRequestResource extends Resource
{
    protected static ?string $model = ApplicationCorrectionRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ApplicationCorrectionRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApplicationCorrectionRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApplicationCorrectionRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplicationCorrectionRequests::route('/'),
            'view' => ViewApplicationCorrectionRequest::route('/{record}'),
            'edit' => EditApplicationCorrectionRequest::route('/{record}/edit'),
        ];
    }
}
