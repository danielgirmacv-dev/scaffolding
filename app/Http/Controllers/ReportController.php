<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\GetSiteBalanceAsOf;
use App\Models\Material;
use App\Models\Rental;
use App\Models\Site;
use App\Models\StockAnomaly;
use App\Services\Reports\ConsolidationReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        protected ConsolidationReportService $reportService,
        protected GetSiteBalanceAsOf $balanceAction
    ) {}

    public function companyBalance()
    {
        $asOfDate = request('as_of', now()->toDateString());
        $category = request('category', 'all');
        $search = trim((string) request('search', ''));

        $data = $this->reportService->getCompanyBalanceReport($asOfDate);
        $materials = $data['materials'];

        if ($category !== 'all') {
            $materials = $materials->where('category', $category)->values();
        }

        if ($search !== '') {
            $term = strtolower($search);
            $materials = $materials->filter(fn ($m): bool => str_contains(strtolower($m->name), $term)
                || str_contains(strtolower((string) $m->item_code), $term)
            )->values();
        }

        return view('reports.company-balance', [
            'sites' => $data['sites'],
            'materials' => $materials,
            'matrix' => $data['matrix'],
            'totals' => $data['totals'],
            'asOfDate' => $asOfDate,
            'category' => $category,
            'search' => $search,
        ]);
    }

    public function costSummary()
    {
        $period = request('period', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $period)) {
            $period = now()->format('Y-m');
        }

        $includeInternal = request('include_internal', '1') !== '0';
        $selectedSiteId = request()->filled('site_id') ? (int) request('site_id') : null;

        $assetReport = $this->reportService->getAssetCostSummaryReport($period);
        $monthlyTrend = $this->reportService->getOverallMonthlyAssetTrend($period, 6);

        $visibleSites = $includeInternal
            ? $assetReport['sites']
            : $assetReport['sites']->where('is_internal', false)->values();

        $selectedSite = $selectedSiteId
            ? $assetReport['sites']->firstWhere('site_id', $selectedSiteId)
            : null;

        $activeTotals = $includeInternal
            ? $assetReport['overall_totals']
            : $assetReport['project_totals'];

        return view('reports.cost-summary', [
            'period' => $period,
            'asOfDate' => $assetReport['as_of_date'],
            'includeInternal' => $includeInternal,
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
        ]);
    }

    public function inventoryCharts()
    {
        $matrix = $this->balanceAction->companyWideMatrix();

        // 1. Total company inventory per material
        $companyLabels = [];
        $companyData = [];
        foreach ($matrix['materials'] as $material) {
            $companyLabels[] = $material->name;
            $companyData[] = round((float) ($matrix['totals'][$material->id] ?? 0.0), 2);
        }

        // 2. Stock balance by site for selected material
        $materialOptions = Material::query()
            ->where('is_active', true)
            ->withCount(['transactions as approved_count' => fn ($q) => $q->where('status', 'approved')])
            ->orderByDesc('approved_count')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $selectedMaterialId = request()->filled('material_id')
            ? (int) request('material_id')
            : (int) ($materialOptions->first()?->id ?? 0);

        $selectedMaterial = $materialOptions->firstWhere('id', $selectedMaterialId);
        $activeSitesByName = Site::query()->where('status', 'active')->orderBy('name')->get();
        $materialRow = $matrix['matrix'][$selectedMaterialId] ?? [];

        $byMaterialLabels = [];
        $byMaterialData = [];
        foreach ($activeSitesByName as $s) {
            $byMaterialLabels[] = $s->code;
            $byMaterialData[] = round((float) ($materialRow[$s->id] ?? 0.0), 2);
        }

        // 3. Material breakdown by selected site
        $siteOptions = Site::query()
            ->where('status', 'active')
            ->withCount(['transactions as approved_count' => fn ($q) => $q->where('status', 'approved')])
            ->orderByDesc('approved_count')
            ->orderBy('name')
            ->get();

        $selectedSiteId = request()->filled('site_id')
            ? (int) request('site_id')
            : (int) ($siteOptions->first()?->id ?? 0);

        $selectedSite = $siteOptions->firstWhere('id', $selectedSiteId);
        $siteRows = $selectedSiteId ? $this->balanceAction->forSite($selectedSiteId) : collect();
        $bySiteLabels = $siteRows->pluck('name')->all();
        $bySiteData = $siteRows->map(fn ($r): float => round((float) $r->balance, 2))->all();

        // 4. Monthly rental revenue by site (ETB)
        $billingPeriod = request('period', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $billingPeriod)) {
            $billingPeriod = now()->format('Y-m');
        }

        $periodOptions = [];
        for ($i = 11; $i >= 0; $i--) {
            $ym = Carbon::now()->subMonths($i)->format('Y-m');
            $periodOptions[$ym] = Carbon::now()->subMonths($i)->format('F Y');
        }

        $revenueRows = DB::select("
            SELECT s.code AS site_code, COALESCE(SUM(r.grand_total_cost), 0) AS total_revenue
            FROM sites s
            LEFT JOIN rentals r ON r.site_id = s.id AND r.billing_period = ?
            WHERE s.deleted_at IS NULL AND s.is_central_store = 0 AND s.status = 'active'
            GROUP BY s.id, s.code
            HAVING total_revenue > 0
            ORDER BY total_revenue DESC
        ", [$billingPeriod]);

        $revenueLabels = array_map(fn ($r) => $r->site_code, $revenueRows);
        $revenueData = array_map(fn ($r) => round((float) $r->total_revenue, 2), $revenueRows);

        // 5. M² coverage by site & material
        $m2Filter = request('m2_filter', 'active_only');
        $m2Materials = Material::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->where('name', 'like', '%CHS%')
                    ->orWhere('name', 'like', '%H-Frame%')
                    ->orWhere('name', 'like', '%H Frame%')
                    ->orWhere('name', 'like', '%Pin Lock%')
                    ->orWhere('name', 'like', '%Pinlock%')
                    ->orWhere('name', 'like', '%Prop%')
                    ->orWhere('unit_of_measure', 'm2')
                    ->orWhere('unit_of_measure', 'M2')
                    ->orWhere('unit_of_measure', 'm²');
            })
            ->orderBy('name')
            ->get();

        $m2Labels = [];
        $m2Datasets = [];
        if ($m2Materials->isNotEmpty()) {
            $materialIds = $m2Materials->pluck('id')->toArray();
            $placeholders = implode(',', array_fill(0, count($materialIds), '?'));
            $m2Rows = DB::select("
                SELECT mt.site_id, mt.material_id,
                    COALESCE(SUM(CASE
                        WHEN mt.direction IN ('in', 'transfer_in', 'adjustment') THEN mt.m2_coverage
                        WHEN mt.direction IN ('out', 'transfer_out', 'damaged', 'lost') THEN -mt.m2_coverage
                        ELSE 0
                    END), 0) AS total_m2
                FROM material_transactions mt
                WHERE mt.status = 'approved' AND mt.material_id IN ({$placeholders})
                  AND mt.m2_coverage IS NOT NULL AND mt.m2_coverage > 0
                GROUP BY mt.site_id, mt.material_id
            ", $materialIds);

            $lookup = [];
            $activeM2SiteIds = [];
            foreach ($m2Rows as $row) {
                $lookup[$row->site_id][$row->material_id] = (float) $row->total_m2;
                if ((float) $row->total_m2 > 0) {
                    $activeM2SiteIds[$row->site_id] = true;
                }
            }

            $m2SitesQuery = Site::query()->where('status', 'active')->where('is_central_store', false)->orderBy('name');
            if ($m2Filter !== 'all') {
                $m2SitesQuery->whereIn('id', array_keys($activeM2SiteIds));
            }
            $m2Sites = $m2SitesQuery->get();
            $m2Labels = $m2Sites->pluck('code')->all();

            $palette = ['#6366f1', '#10b981', '#f59e0b', '#06b6d4', '#8b5cf6', '#ec4899'];
            foreach ($m2Materials as $idx => $mat) {
                $series = [];
                $hasVal = false;
                foreach ($m2Sites as $site) {
                    $val = round($lookup[$site->id][$mat->id] ?? 0.0, 2);
                    if ($val > 0) {
                        $hasVal = true;
                    }
                    $series[] = $val;
                }
                if ($hasVal || $m2Filter === 'all') {
                    $m2Datasets[] = [
                        'label' => $mat->name,
                        'data' => $series,
                        'backgroundColor' => $palette[$idx % count($palette)],
                        'borderRadius' => 4,
                    ];
                }
            }
        }

        return view('reports.inventory-charts', compact(
            'companyLabels',
            'companyData',
            'materialOptions',
            'selectedMaterialId',
            'selectedMaterial',
            'byMaterialLabels',
            'byMaterialData',
            'siteOptions',
            'selectedSiteId',
            'selectedSite',
            'bySiteLabels',
            'bySiteData',
            'billingPeriod',
            'periodOptions',
            'revenueLabels',
            'revenueData',
            'm2Filter',
            'm2Labels',
            'm2Datasets',
        ));
    }

    public function anomalies()
    {
        $anomalies = StockAnomaly::with(['site', 'material'])
            ->orderBy('status')
            ->orderByDesc('id')
            ->paginate(30);

        return view('reports.anomalies', compact('anomalies'));
    }
}
