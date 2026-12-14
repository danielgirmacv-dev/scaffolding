<?php

namespace App\Filament\Pages;

use App\Actions\Inventory\CalculateRentalCost;
use App\Models\Material;
use App\Services\Reports\ConsolidationReportService;
use App\Support\FilamentRoleAccess;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class CostSummaryReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'Financial / Reports';

    protected static ?string $navigationLabel = 'COST Summary';

    protected static ?string $title = 'COST Summary Rollup';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.cost-summary-report';

    #[Url]
    public string $period = '';

    public static function canAccess(): bool
    {
        return FilamentRoleAccess::canViewRentals();
    }

    public function mount(): void
    {
        if (empty($this->period)) {
            $this->period = now()->format('Y-m');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit_material_rates')
                ->label('Edit Material Rates / Depreciation')
                ->icon('heroicon-o-adjustments-horizontal')
                ->color('gray')
                ->visible(fn (): bool => FilamentRoleAccess::canManageRentals() || FilamentRoleAccess::canManageMaterials())
                ->form([
                    Forms\Components\Select::make('material_id')
                        ->label('Material')
                        ->options(fn (): array => Material::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if (! $state) {
                                return;
                            }
                            $material = Material::find($state);
                            if ($material) {
                                $set('market_rate_per_day', (float) $material->market_rate_per_day);
                                $set('eeig_discount_percent', (float) $material->eeig_discount_percent);
                                $set('depreciation_rate_per_day', (float) $material->depreciation_rate_per_day);
                            }
                        }),
                    Forms\Components\TextInput::make('market_rate_per_day')
                        ->label('Market Rate / Day (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Forms\Components\TextInput::make('eeig_discount_percent')
                        ->label('EEIG Discount (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),
                    Forms\Components\TextInput::make('depreciation_rate_per_day')
                        ->label('Depreciation Rate / Day (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Forms\Components\Toggle::make('recompute_period')
                        ->label(fn (): string => "Recompute rentals for {$this->period} after saving")
                        ->default(true),
                ])
                ->action(function (array $data, CalculateRentalCost $calculator): void {
                    $material = Material::findOrFail((int) $data['material_id']);
                    $material->update([
                        'market_rate_per_day' => $data['market_rate_per_day'],
                        'eeig_discount_percent' => $data['eeig_discount_percent'],
                        'depreciation_rate_per_day' => $data['depreciation_rate_per_day'],
                    ]);

                    if (! empty($data['recompute_period'])) {
                        $calculator->computeForPeriod($this->period);
                    }

                    Notification::make()
                        ->success()
                        ->title("Updated rates for {$material->name}")
                        ->body('Effective/day is now ETB '.number_format($material->fresh()->effective_daily_rate, 4).'.')
                        ->send();
                }),
            Action::make('compute_rentals')
                ->label('Compute Monthly Rentals')
                ->icon('heroicon-o-calculator')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Compute Monthly Rentals')
                ->modalDescription(fn (): string => "Calculate and snapshot rental costs for all active project sites for billing period {$this->period} (including 15% VAT)?")
                ->visible(fn (): bool => FilamentRoleAccess::canManageRentals())
                ->action(function (CalculateRentalCost $calculator): void {
                    $rentals = $calculator->computeForPeriod($this->period);
                    $totalCost = (float) $rentals->sum('grand_total_cost');

                    Notification::make()
                        ->success()
                        ->title("Rentals computed for {$this->period}")
                        ->body("Generated {$rentals->count()} rental line items totaling ETB ".number_format($totalCost, 2).'.')
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $reportService = app(ConsolidationReportService::class);
        $rows = $reportService->getCostSummaryReport($this->period);

        $totalDepreciation = $rows->sum('depreciation_cost');
        $totalSubtotal = $rows->sum('subtotal_cost');
        $totalVat = $rows->sum('vat_amount');
        $grandTotal = $rows->sum('grand_total_cost');
        $totalItems = $rows->sum('total_items_rented');

        return [
            'rows' => $rows,
            'period' => $this->period,
            'totalDepreciation' => $totalDepreciation,
            'totalSubtotal' => $totalSubtotal,
            'totalVat' => $totalVat,
            'grandTotal' => $grandTotal,
            'totalItems' => $totalItems,
        ];
    }
}
