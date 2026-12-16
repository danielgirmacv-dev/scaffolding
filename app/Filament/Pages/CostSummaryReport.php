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

    public bool $includeInternal = true;

    public ?int $selectedSiteId = null;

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

    public function selectSite(int $siteId): void
    {
        $this->selectedSiteId = $this->selectedSiteId === $siteId ? null : $siteId;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit_material_rates')
                ->label('Edit Material Cost / Useful Life')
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
                                $set('replacement_cost', (float) $material->replacement_cost);
                                $set('useful_life_years', (int) ($material->useful_life_years ?: 4));
                                $set('market_rate_per_day', (float) $material->market_rate_per_day);
                                $set('eeig_discount_percent', (float) $material->eeig_discount_percent);
                                $set('depreciation_rate_per_day', (float) $material->depreciation_rate_per_day);
                            }
                        }),
                    Forms\Components\TextInput::make('replacement_cost')
                        ->label('Purchase / Replacement Cost (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Forms\Components\TextInput::make('useful_life_years')
                        ->label('Useful Life (Years)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(50)
                        ->default(4)
                        ->required(),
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
                        ->label('Rental Depr. Rate / Day (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Forms\Components\Toggle::make('recompute_period')
                        ->label(fn (): string => "Recompute rental snapshots for {$this->period} after saving")
                        ->default(true),
                ])
                ->action(function (array $data, CalculateRentalCost $calculator): void {
                    $material = Material::findOrFail((int) $data['material_id']);
                    $material->update([
                        'replacement_cost' => $data['replacement_cost'],
                        'useful_life_years' => (int) $data['useful_life_years'],
                        'market_rate_per_day' => $data['market_rate_per_day'],
                        'eeig_discount_percent' => $data['eeig_discount_percent'],
                        'depreciation_rate_per_day' => $data['depreciation_rate_per_day'],
                    ]);

                    if (! empty($data['recompute_period'])) {
                        $calculator->computeForPeriod($this->period);
                    }

                    $fresh = $material->fresh();
                    Notification::make()
                        ->success()
                        ->title("Updated {$material->name}")
                        ->body('Monthly asset depr.: ETB '.number_format($fresh->asset_monthly_depreciation, 4).' | Daily: ETB '.number_format($fresh->asset_daily_depreciation, 4).'.')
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
        $assetReport = $reportService->getAssetCostSummaryReport($this->period);
        $monthlyTrend = $reportService->getOverallMonthlyAssetTrend($this->period, 6);

        $visibleSites = $this->includeInternal
            ? $assetReport['sites']
            : $assetReport['sites']->where('is_internal', false)->values();

        // Default to first site with stock if none selected yet? Keep null until clicked, or allow instant click!
        $selectedSite = $this->selectedSiteId
            ? $assetReport['sites']->firstWhere('site_id', $this->selectedSiteId)
            : null;

        $activeTotals = $this->includeInternal
            ? $assetReport['overall_totals']
            : $assetReport['project_totals'];

        return [
            'period' => $this->period,
            'asOfDate' => $assetReport['as_of_date'],
            'visibleSites' => $visibleSites,
            'projectTotals' => $assetReport['project_totals'],
            'internalTotals' => $assetReport['internal_totals'],
            'overallTotals' => $assetReport['overall_totals'],
            'activeTotals' => $activeTotals,
            'selectedSite' => $selectedSite,
            'monthlyTrend' => $monthlyTrend,
            'cumulativeAssetDepr' => round((float) $monthlyTrend->sum('monthly_depreciation'), 2),
            'cumulativeVat' => round((float) $monthlyTrend->sum('vat_amount'), 2),
            'cumulativeGrandTotal' => round((float) $monthlyTrend->sum('grand_total_cost'), 2),
        ];
    }
}
