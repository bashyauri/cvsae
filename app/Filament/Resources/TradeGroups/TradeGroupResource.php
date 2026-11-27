<?php

namespace App\Filament\Resources\TradeGroups;

use App\Filament\Resources\TradeGroups\Pages\EditTradeGroup;
use App\Filament\Resources\TradeGroups\Pages\ListTradeGroups;
use App\Filament\Resources\TradeGroups\Schemas\TradeGroupForm;
use App\Filament\Resources\TradeGroups\Tables\TradeGroupsTable;
use App\Models\TradeGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TradeGroupResource extends Resource
{
    protected static ?string $model = TradeGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TradeGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TradeGroupsTable::configure($table);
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
            'index' => ListTradeGroups::route('/'),
            'edit' => EditTradeGroup::route('/{record}/edit'),
        ];
    }
}
