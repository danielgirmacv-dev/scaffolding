<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\GetSiteBalanceAsOf;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Site;
use Carbon\Carbon;

class MaterialController extends Controller
{
    public function index(GetSiteBalanceAsOf $balanceAction)
    {
        $activeCategory = request('category', 'all');

        $allMaterials = Material::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $totalMaterials = $allMaterials->count();
        $scaffoldingCount = $allMaterials->where('category', 'Scaffolding')->count();
        $formworkCount = $allMaterials->where('category', 'Formwork')->count();
        $activeMaterials = $allMaterials->where('is_active', true)->count();

        $materials = $activeCategory !== 'all'
            ? $allMaterials->where('category', $activeCategory)->values()
            : $allMaterials;

        $matrixData = $balanceAction->companyWideMatrix();
        $stockVolumes = collect($matrixData['totals'])->map(fn ($qty): float => max(0.0, round((float) $qty, 2)));

        $centralStore = Site::centralStore()->first();
        $depotStock = 0.0;
        $depotOut = 0.0;
        if ($centralStore) {
            foreach ($matrixData['matrix'] as $matBalances) {
                $depotStock += max(0.0, (float) ($matBalances[$centralStore->id] ?? 0.0));
            }
            $depotOut = (float) MaterialTransaction::where('site_id', $centralStore->id)
                ->where('status', 'approved')
                ->whereIn('direction', ['out', 'transfer_out', 'damaged', 'lost'])
                ->sum('quantity');
        }

        $totalTransactions = MaterialTransaction::where('status', 'approved')->count();
        $activeSites = Site::projectSites()->active()->count();

        $months = collect(range(5, 0))->map(fn (int $n): string => Carbon::now()->subMonths($n)->format('Y-m'));
        $monthLabels = $months->map(fn (string $ym): string => Carbon::createFromFormat('Y-m', $ym)->format('M Y'))->toArray();

        $scaffoldingTrend = [];
        $formworkTrend = [];
        foreach ($months as $ym) {
            [$y, $m] = explode('-', $ym);
            $scaffoldingTrend[] = round((float) MaterialTransaction::where('status', 'approved')
                ->whereHas('material', fn ($q) => $q->where('category', 'Scaffolding'))
                ->whereYear('transaction_date', $y)
                ->whereMonth('transaction_date', $m)
                ->sum('quantity'), 0);
            $formworkTrend[] = round((float) MaterialTransaction::where('status', 'approved')
                ->whereHas('material', fn ($q) => $q->where('category', 'Formwork'))
                ->whereYear('transaction_date', $y)
                ->whereMonth('transaction_date', $m)
                ->sum('quantity'), 0);
        }

        return view('materials.index', compact(
            'materials',
            'activeCategory',
            'totalMaterials',
            'scaffoldingCount',
            'formworkCount',
            'activeMaterials',
            'stockVolumes',
            'depotStock',
            'depotOut',
            'totalTransactions',
            'activeSites',
            'monthLabels',
            'scaffoldingTrend',
            'formworkTrend',
        ));
    }

    public function show(Material $material)
    {
        $transactions = $material->transactions()
            ->with('site')
            ->where('status', 'approved')
            ->orderByDesc('transaction_date')
            ->limit(20)
            ->get();

        return view('materials.show', compact('material', 'transactions'));
    }
}
