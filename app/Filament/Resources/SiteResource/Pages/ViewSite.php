<?php

namespace App\Filament\Resources\SiteResource\Pages;

use App\Filament\Resources\MaterialTransactionResource;
use App\Filament\Resources\SiteResource;
use App\Support\FilamentRoleAccess;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSite extends ViewRecord
{
    protected static string $resource = SiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('add_material')
                ->label('Add Material')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->url(fn (): string => MaterialTransactionResource::getUrl('create', [
                    'site_id' => $this->record->getKey(),
                    'direction' => 'in',
                ]))
                ->visible(fn (): bool => FilamentRoleAccess::canCreateTransactions()
                    && in_array('in', FilamentRoleAccess::allowedTransactionDirections(), true)
                ),
            Actions\EditAction::make(),
        ];
    }
}
