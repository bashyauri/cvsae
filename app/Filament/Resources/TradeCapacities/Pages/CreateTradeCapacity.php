<?php

namespace App\Filament\Resources\TradeCapacities\Pages;

use App\Filament\Resources\TradeCapacities\TradeCapacityResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTradeCapacity extends CreateRecord
{
    protected static string $resource = TradeCapacityResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        unset($data['reason']);
        $data['created_by'] = auth()->id();

        return static::getModel()::create($data);
    }
}
