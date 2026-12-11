<?php

namespace App\Filament\Resources\SiteResource\RelationManagers;

use App\Filament\Resources\MaterialTransactionResource;
use App\Models\MaterialTransaction;
use App\Support\FilamentRoleAccess;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Site Transactions';

    protected static ?string $icon = 'heroicon-o-arrows-right-left';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('transaction_no')
            ->defaultSort('transaction_date', 'desc')
            ->recordUrl(fn (MaterialTransaction $record): string => MaterialTransactionResource::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('transaction_no')
                    ->label('Tx #')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('transaction_date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.name')
                    ->label('Material')
                    ->searchable()
                    ->sortable()
                    ->limit(35),
                Tables\Columns\BadgeColumn::make('direction')
                    ->colors([
                        'success' => fn ($state): bool => in_array($state, ['in', 'transfer_in'], true),
                        'danger' => fn ($state): bool => in_array($state, ['out', 'transfer_out', 'damaged', 'lost'], true),
                        'warning' => 'adjustment',
                    ]),
                Tables\Columns\TextColumn::make('quantity')
                    ->formatStateUsing(fn ($state): string => extension_loaded('intl')
                        ? Number::format((float) $state, precision: 2)
                        : number_format((float) $state, 2)
                    )
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('m2_coverage')
                    ->label('M² / Set')
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state): string => filled($state)
                        ? (extension_loaded('intl') ? Number::format((float) $state, precision: 2) : number_format((float) $state, 2)).' m²'
                        : '—'
                    )
                    ->toggleable(),
                Tables\Columns\TextColumn::make('fromSite.code')
                    ->label('From')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('toSite.code')
                    ->label('To')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('ref_no')
                    ->label('Ref #')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('supplier_name')
                    ->label('Supplier')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending_approval',
                        'success' => 'approved',
                        'danger' => 'rejected',
                        'gray' => 'draft',
                    ]),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created by')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('direction')
                    ->options([
                        'in' => 'In',
                        'out' => 'Out',
                        'transfer_out' => 'Transfer out',
                        'transfer_in' => 'Transfer in',
                        'adjustment' => 'Adjustment',
                        'damaged' => 'Damaged',
                        'lost' => 'Lost',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending_approval' => 'Pending approval',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'draft' => 'Draft',
                    ]),
                Tables\Filters\SelectFilter::make('material_id')
                    ->label('Material')
                    ->relationship('material', 'name'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('add_material')
                    ->label('Add Material to Site')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->url(fn (): string => MaterialTransactionResource::getUrl('create', [
                        'site_id' => $this->getOwnerRecord()->getKey(),
                        'direction' => 'in',
                    ]))
                    ->visible(fn (): bool => FilamentRoleAccess::canCreateTransactions()
                        && in_array('in', FilamentRoleAccess::allowedTransactionDirections(), true)
                    ),
                Tables\Actions\Action::make('create_transaction')
                    ->label('New Transaction')
                    ->icon('heroicon-o-arrows-right-left')
                    ->url(fn (): string => MaterialTransactionResource::getUrl('create', [
                        'site_id' => $this->getOwnerRecord()->getKey(),
                    ]))
                    ->visible(fn (): bool => FilamentRoleAccess::canCreateTransactions()),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn (MaterialTransaction $record): string => MaterialTransactionResource::getUrl('view', ['record' => $record])),
            ])
            ->bulkActions([]);
    }
}
