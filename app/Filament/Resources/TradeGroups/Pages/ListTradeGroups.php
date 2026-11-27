<?php

namespace App\Filament\Resources\TradeGroups\Pages;

use App\Filament\Resources\TradeGroups\TradeGroupResource;
use Filament\Resources\Pages\ListRecords;

class ListTradeGroups extends ListRecords
{
    protected static string $resource = TradeGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
