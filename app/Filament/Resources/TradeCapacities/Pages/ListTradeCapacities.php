<?php

namespace App\Filament\Resources\TradeCapacities\Pages;

use App\Filament\Resources\TradeCapacities\TradeCapacityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTradeCapacities extends ListRecords
{
    protected static string $resource = TradeCapacityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
