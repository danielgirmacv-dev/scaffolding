<?php

namespace App\Filament\Resources\MaterialTransactionResource\Pages;

use App\Filament\Resources\MaterialTransactionResource;
use App\Models\MaterialTransaction;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMaterialTransaction extends ViewRecord
{
    protected static string $resource = MaterialTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make()
                ->modalDescription('Are you sure you want to delete this transaction? Any linked inter-site transfer record will also be deleted.')
                ->using(fn (MaterialTransaction $record) => MaterialTransactionResource::deleteTransaction($record)),
        ];
    }
}
