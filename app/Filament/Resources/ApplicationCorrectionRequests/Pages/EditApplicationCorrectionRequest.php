<?php

namespace App\Filament\Resources\ApplicationCorrectionRequests\Pages;

use App\Filament\Resources\ApplicationCorrectionRequests\ApplicationCorrectionRequestResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditApplicationCorrectionRequest extends EditRecord
{
    protected static string $resource = ApplicationCorrectionRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);

        if (in_array($record->status, ['approved', 'rejected'], true) && $record->getOriginal('status') === 'pending') {
            $record->reviewed_by = auth()->id();
            $record->reviewed_at = now();
        }

        $record->save();

        return $record;
    }
}
