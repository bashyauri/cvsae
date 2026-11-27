<?php

namespace App\Filament\Resources\CvsaeApplications;

use App\Filament\Resources\CvsaeApplications\Pages\ListCvsaeApplications;
use App\Filament\Resources\CvsaeApplications\Pages\ViewCvsaeApplication;
use App\Filament\Resources\CvsaeApplications\Schemas\CvsaeApplicationForm;
use App\Filament\Resources\CvsaeApplications\Schemas\CvsaeApplicationInfolist;
use App\Filament\Resources\CvsaeApplications\Tables\CvsaeApplicationsTable;
use App\Models\CvsaeApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CvsaeApplicationResource extends Resource
{
    protected static ?string $model = CvsaeApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return CvsaeApplicationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CvsaeApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CvsaeApplicationsTable::configure($table);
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
            'index' => ListCvsaeApplications::route('/'),
            'view' => ViewCvsaeApplication::route('/{record}'),
        ];
    }
}
