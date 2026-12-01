<?php

namespace App\Filament\Resources\TradeCapacities\Pages;

use App\Filament\Resources\TradeCapacities\TradeCapacityResource;
use App\Services\Cvsae\TradeGroupCapacityDistributor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateTradeCapacity extends CreateRecord
{
    protected static string $resource = TradeCapacityResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        unset($data['reason']);
        $data['created_by'] = auth()->id();

        return DB::transaction(function () use ($data): Model {
            $capacity = static::getModel()::create($data);
            app(TradeGroupCapacityDistributor::class)->distribute(
                (int) $capacity->academic_session_id,
                (int) $capacity->trade_id,
                (int) $capacity->capacity,
            );

            return $capacity;
        });
    }
}
