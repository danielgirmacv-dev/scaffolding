<?php

namespace App\Filament\Pages;

use App\Actions\Inventory\CalculateRentalCost;
use App\Services\Reports\ConsolidationReportService;
use App\Support\FilamentRoleAccess;
use Filament\Actions\Action;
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

        $totalSubtotal = $rows->sum('subtotal_cost');
        $totalVat = $rows->sum('vat_amount');
        $grandTotal = $rows->sum('grand_total_cost');
        $totalItems = $rows->sum('total_items_rented');

        return [
            'rows' => $rows,
            'period' => $this->period,
            'totalSubtotal' => $totalSubtotal,
            'totalVat' => $totalVat,
            'grandTotal' => $grandTotal,
            'totalItems' => $totalItems,
        ];
    }
}
