<?php

namespace App\Filament\Resources\TradeCapacities;

use App\Filament\Resources\TradeCapacities\Pages\CreateTradeCapacity;
use App\Filament\Resources\TradeCapacities\Pages\EditTradeCapacity;
use App\Filament\Resources\TradeCapacities\Pages\ListTradeCapacities;
use App\Filament\Resources\TradeCapacities\Schemas\TradeCapacityForm;
use App\Filament\Resources\TradeCapacities\Tables\TradeCapacitiesTable;
use App\Models\TradeCapacity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TradeCapacityResource extends Resource
{
    protected static ?string $model = TradeCapacity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TradeCapacityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TradeCapacitiesTable::configure($table);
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
            'index' => ListTradeCapacities::route('/'),
            'create' => CreateTradeCapacity::route('/create'),
            'edit' => EditTradeCapacity::route('/{record}/edit'),
        ];
    }
}
