<?php

namespace App\Services\Reports;

use App\Actions\Inventory\GetSiteBalanceAsOf;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Rental;
use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ConsolidationReportService
{
    public function __construct(
        protected GetSiteBalanceAsOf $balanceAction
    ) {}

    /**
     * Replaces "Company Balance" sheet: Cross-tab matrix of stock across all sites.
     *
     * @return array{sites: Collection<int, Site>, materials: Collection<int, Material>, matrix: array<int, array<int, float>>, totals: array<int, float>}
     */
    public function getCompanyBalanceReport(?string $asOfDate = null): array
    {
        return $this->balanceAction->companyWideMatrix($asOfDate);
    }

    /**
     * Replaces "COST summary" sheet: High-level rollup per site for a billing period.
     *
     * @param  string  $billingPeriod  Format YYYY-MM
     * @return Collection<int, object{site_id: int, site_code: string, site_name: string, client: string|null, total_items_rented: int, depreciation_cost: float, subtotal_cost: float, vat_amount: float, grand_total_cost: float}>
     */
    public function getCostSummaryReport(string $billingPeriod): Collection
    {
        $rows = DB::select("
            SELECT 
                s.id as site_id,
                s.code as site_code,
                s.name as site_name,
                s.client,
                COUNT(r.id) as total_items_rented,
                COALESCE(SUM(r.depreciation_rate_snapshot * r.quantity_on_rent * r.days_used), 0) as depreciation_cost,
                COALESCE(SUM(r.subtotal_cost), 0) as subtotal_cost,
                COALESCE(SUM(r.vat_amount), 0) as vat_amount,
                COALESCE(SUM(r.grand_total_cost), 0) as grand_total_cost
            FROM sites s
            LEFT JOIN rentals r ON r.site_id = s.id AND r.billing_period = ?
            WHERE s.is_central_store = 0 
              AND s.code NOT IN ('CENTRAL STORE', 'CS', 'C/STORE', 'SCAFF', 'SCAFF-CHAKA', 'CHAKA', 'PRODUCTION')
              AND s.deleted_at IS NULL
            GROUP BY s.id, s.code, s.name, s.client
            ORDER BY s.name ASC
        ", [$billingPeriod]);

        return collect($rows)->map(function ($row) {
            $row->depreciation_cost = (float) $row->depreciation_cost;
            $row->subtotal_cost = (float) $row->subtotal_cost;
            $row->vat_amount = (float) $row->vat_amount;
            $row->grand_total_cost = (float) $row->grand_total_cost;

            return $row;
        });
    }

    /**
     * Fixed-Asset 4-Year Depreciation COST Summary across ALL sites for a billing period (YYYY-MM).
     * Formula:
     *   Asset Value = Qty on Site * Unit Replacement Cost
     *   Monthly Cost (Depreciation) = Asset Value / (Useful Life Years * 12)
     *   Daily Cost = Asset Value / (Useful Life Years * 12 * 30)
     *   Grand Total = Monthly Cost + 15% VAT
     *
     * @return array{
     *     period: string,
     *     as_of_date: string,
     *     sites: Collection<int, object>,
     *     project_totals: array<string, float|int>,
     *     internal_totals: array<string, float|int>,
     *     overall_totals: array<string, float|int>
     * }
     */
    public function getAssetCostSummaryReport(string $billingPeriod): array
    {
        $endOfMonth = Carbon::createFromFormat('Y-m', $billingPeriod)->endOfMonth()->toDateString();
        $matrixData = $this->balanceAction->companyWideMatrix($endOfMonth);

        $siteRows = collect();

        foreach ($matrixData['sites'] as $site) {
            $items = collect();

            foreach ($matrixData['materials'] as $material) {
                $qty = max(0.0, (float) ($matrixData['matrix'][$material->id][$site->id] ?? 0.0));

                if ($qty <= 0) {
                    continue;
                }

                $unitCost = (float) $material->replacement_cost;
                $usefulLifeYears = max(1, (int) ($material->useful_life_years ?: 4));
                $assetValue = round($qty * $unitCost, 2);
                $monthlyDepr = round($assetValue / ($usefulLifeYears * 12), 2);
                $dailyDepr = round($assetValue / ($usefulLifeYears * 12 * 30), 2);
                $itemVat = round($monthlyDepr * 0.15, 2);
                $itemTotal = round($monthlyDepr + $itemVat, 2);

                $items->push((object) [
                    'material_id' => $material->id,
                    'item_code' => $material->item_code,
                    'name' => $material->name,
                    'category' => $material->category,
                    'unit_of_measure' => $material->unit_of_measure,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'useful_life_years' => $usefulLifeYears,
                    'asset_value' => $assetValue,
                    'monthly_depreciation' => $monthlyDepr,
                    'daily_depreciation' => $dailyDepr,
                    'vat_amount' => $itemVat,
                    'grand_total_cost' => $itemTotal,
                ]);
            }

            $totalAssetValue = round((float) $items->sum('asset_value'), 2);
            $monthlyCost = round((float) $items->sum('monthly_depreciation'), 2);
            $dailyCost = round((float) $items->sum('daily_depreciation'), 2);
            $vatAmount = round($monthlyCost * 0.15, 2);
            $grandTotal = round($monthlyCost + $vatAmount, 2);
            $isInternal = $site->isCentralStore() || $site->isSubStore() || $site->isProduction();

            $siteRows->push((object) [
                'site_id' => $site->id,
                'site_code' => $site->code,
                'site_name' => $site->name,
                'client' => $site->client,
                'type_label' => $site->type_label,
                'is_internal' => $isInternal,
                'materials_count' => $items->count(),
                'total_units' => (float) $items->sum('qty'),
                'total_asset_value' => $totalAssetValue,
                'monthly_depreciation' => $monthlyCost,
                'daily_depreciation' => $dailyCost,
                'vat_amount' => $vatAmount,
                'grand_total_cost' => $grandTotal,
                'items' => $items->sortByDesc('asset_value')->values(),
            ]);
        }

        // Order: Project sites first (highest asset value first), then Internal depots
        $sortedSites = $siteRows->sortBy([
            fn ($a, $b) => $a->is_internal <=> $b->is_internal,
            fn ($a, $b) => $b->total_asset_value <=> $a->total_asset_value,
            fn ($a, $b) => strcmp($a->site_name, $b->site_name),
        ])->values();

        $sumGroup = fn (Collection $group): array => [
            'sites_count' => $group->where('materials_count', '>', 0)->count(),
            'total_units' => round((float) $group->sum('total_units'), 2),
            'asset_value' => round((float) $group->sum('total_asset_value'), 2),
            'monthly_depreciation' => round((float) $group->sum('monthly_depreciation'), 2),
            'vat_amount' => round((float) $group->sum('vat_amount'), 2),
            'grand_total_cost' => round((float) $group->sum('grand_total_cost'), 2),
        ];

        $projectGroup = $sortedSites->where('is_internal', false);
        $internalGroup = $sortedSites->where('is_internal', true);

        return [
            'period' => $billingPeriod,
            'as_of_date' => $endOfMonth,
            'sites' => $sortedSites,
            'project_totals' => $sumGroup($projectGroup),
            'internal_totals' => $sumGroup($internalGroup),
            'overall_totals' => $sumGroup($sortedSites),
        ];
    }

    /**
     * Multi-month overall company scaffolding cost summary ending at $endPeriod.
     *
     * @return Collection<int, object{period: string, label: string, active_sites: int, total_asset_value: float, monthly_depreciation: float, vat_amount: float, grand_total_cost: float, project_grand_total: float, internal_grand_total: float}>
     */
    public function getOverallMonthlyAssetTrend(string $endPeriod, int $monthsCount = 6): Collection
    {
        $anchor = Carbon::createFromFormat('Y-m', $endPeriod)->startOfMonth();
        $trend = collect();

        for ($i = $monthsCount - 1; $i >= 0; $i--) {
            $month = $anchor->copy()->subMonths($i);
            $ym = $month->format('Y-m');
            $summary = $this->getAssetCostSummaryReport($ym);

            $trend->push((object) [
                'period' => $ym,
                'label' => $month->format('M Y'),
                'active_sites' => (int) $summary['overall_totals']['sites_count'],
                'total_asset_value' => (float) $summary['overall_totals']['asset_value'],
                'monthly_depreciation' => (float) $summary['overall_totals']['monthly_depreciation'],
                'vat_amount' => (float) $summary['overall_totals']['vat_amount'],
                'grand_total_cost' => (float) $summary['overall_totals']['grand_total_cost'],
                'project_grand_total' => (float) $summary['project_totals']['grand_total_cost'],
                'internal_grand_total' => (float) $summary['internal_totals']['grand_total_cost'],
            ]);
        }

        return $trend;
    }

    /**
     * Replaces "RENTAL COST AN." sheet: Itemized cost analysis per material per site.
     *
     * @return Collection<int, Rental>
     */
    public function getRentalCostAnalysisReport(string $billingPeriod, ?int $siteId = null): Collection
    {
        $query = Rental::with(['site', 'material'])
            ->where('billing_period', $billingPeriod);

        if ($siteId !== null) {
            $query->where('site_id', $siteId);
        }

        return $query->orderBy('site_id')->orderBy('material_id')->get();
    }

    /**
     * Inter-site transfer audit trail with full user and device accountability.
     *
     * @return Collection<int, MaterialTransaction>
     */
    public function getTransferAuditTrail(
        ?int $fromSiteId = null,
        ?int $toSiteId = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $query = MaterialTransaction::with(['material', 'fromSite', 'toSite', 'creator', 'approver'])
            ->whereIn('direction', ['transfer_out', 'transfer_in']);

        if ($fromSiteId !== null) {
            $query->where('from_site_id', $fromSiteId);
        }

        if ($toSiteId !== null) {
            $query->where('to_site_id', $toSiteId);
        }

        if ($startDate !== null) {
            $query->where('transaction_date', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->where('transaction_date', '<=', $endDate);
        }

        return $query->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->get();
    }
}
