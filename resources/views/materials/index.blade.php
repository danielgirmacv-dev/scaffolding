@extends('layouts.app')
@section('page-title', 'Material Dashboard')
@section('page-subtitle', 'Scaffolding & Formwork Catalog · Live Stock Volumes & Rates')

@section('topbar-actions')
    <a href="{{ route('reports.company-balance') }}" class="btn btn-outline btn-sm">
        <i data-lucide="table-2" style="width:14px;height:14px;"></i> Company Balance Sheet
    </a>
    <a href="{{ route('reports.inventory-charts') }}" class="btn btn-primary btn-sm">
        <i data-lucide="bar-chart-2" style="width:14px;height:14px;"></i> Inventory Visual Dashboard
    </a>
@endsection

@section('content')
{{-- ── KPI Cards ─────────────────────────────────────── --}}
<div class="stats-grid fade-in" style="margin-bottom:20px;">
    <div class="stat-card purple">
        <div class="stat-icon purple"><i data-lucide="boxes" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Total Materials</div>
        <div class="stat-value">{{ $totalMaterials }}</div>
        <div class="stat-sub">{{ $activeMaterials }} active in catalog</div>
    </div>

    <div class="stat-card blue">
        <div class="stat-icon blue"><i data-lucide="layers" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Scaffolding Items</div>
        <div class="stat-value">{{ $scaffoldingCount }}</div>
        <div class="stat-sub">{{ round($scaffoldingCount / max($totalMaterials, 1) * 100) }}% of catalog</div>
    </div>

    <div class="stat-card teal">
        <div class="stat-icon teal"><i data-lucide="layout-grid" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Formwork Items</div>
        <div class="stat-value">{{ $formworkCount }}</div>
        <div class="stat-sub">{{ round($formworkCount / max($totalMaterials, 1) * 100) }}% of catalog</div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green"><i data-lucide="warehouse" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Central Depot Stock</div>
        <div class="stat-value">{{ number_format($depotStock, 0) }}</div>
        <div class="stat-sub">{{ number_format($depotOut, 0) }} units dispatched</div>
    </div>

    <div class="stat-card amber">
        <div class="stat-icon amber"><i data-lucide="building-2" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Active Project Sites</div>
        <div class="stat-value">{{ $activeSites }}</div>
        <div class="stat-sub">{{ number_format($totalTransactions) }} approved movements</div>
    </div>
</div>

{{-- ── 6-Month Category Trend Charts ──────────────────── --}}
<div class="grid-2 fade-in-2" style="margin-bottom:20px;">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Scaffolding — 6-Month Approved Volume</div>
                <div class="card-subtitle">Monthly approved unit movement</div>
            </div>
        </div>
        <div class="card-body" style="height:240px;">
            <canvas id="viewerScaffoldingTrendChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Formwork — 6-Month Approved Volume</div>
                <div class="card-subtitle">Monthly approved unit movement</div>
            </div>
        </div>
        <div class="card-body" style="height:240px;">
            <canvas id="viewerFormworkTrendChart"></canvas>
        </div>
    </div>
</div>

{{-- ── Material Catalog & Live Stock Volume ────────────── --}}
<div class="card fade-in-3">
    <div class="card-header">
        <div>
            <div class="card-title">Scaffolding &amp; Formwork Catalog</div>
            <div class="card-subtitle">{{ $materials->count() }} materials · Exact net company stock volume, fixed-asset depreciation &amp; rental rates</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('materials.index') }}" class="btn btn-sm {{ $activeCategory === 'all' ? 'btn-primary' : 'btn-outline' }}">
                All ({{ $totalMaterials }})
            </a>
            <a href="{{ route('materials.index', ['category' => 'Scaffolding']) }}" class="btn btn-sm {{ $activeCategory === 'Scaffolding' ? 'btn-primary' : 'btn-outline' }}">
                Scaffolding ({{ $scaffoldingCount }})
            </a>
            <a href="{{ route('materials.index', ['category' => 'Formwork']) }}" class="btn btn-sm {{ $activeCategory === 'Formwork' ? 'btn-primary' : 'btn-outline' }}">
                Formwork ({{ $formworkCount }})
            </a>
        </div>
    </div>

    @php
        $maxVol = max(1.0, (float) $stockVolumes->max());
    @endphp

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Material Name</th>
                    <th>Category</th>
                    <th>UoM</th>
                    <th class="text-right">Unit Cost</th>
                    <th class="text-right">Asset Depr./Day</th>
                    <th class="text-right">Market/Day</th>
                    <th class="text-right">Eff. Rate/Day</th>
                    <th style="min-width:150px;">Stock Volume</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $mat)
                    @php
                        $vol = (float) ($stockVolumes[$mat->id] ?? 0.0);
                        $pct = min(100, ($vol / $maxVol) * 100);
                    @endphp
                    <tr>
                        <td class="font-mono" style="color:var(--text-muted);">{{ $mat->item_code ?? '—' }}</td>
                        <td style="font-weight:600;">
                            <a href="{{ route('materials.show', $mat) }}" style="color:var(--text-primary); text-decoration:none;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-primary)'">
                                {{ $mat->name }}
                            </a>
                        </td>
                        <td><span class="badge {{ $mat->category === 'Scaffolding' ? 'badge-purple' : 'badge-teal' }}">{{ $mat->category }}</span></td>
                        <td><span class="badge badge-gray">{{ $mat->unit_of_measure }}</span></td>
                        <td class="text-right font-mono">{{ number_format((float) $mat->replacement_cost, 2) }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $mat->asset_daily_depreciation, 4) }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $mat->market_rate_per_day, 2) }}</td>
                        <td class="text-right font-mono text-green font-bold">{{ number_format((float) $mat->effective_daily_rate, 4) }}</td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="progress-bar-wrap" style="flex:1;">
                                    <div class="progress-bar-fill" style="width:{{ $pct }}%;background:{{ $mat->category === 'Scaffolding' ? '#6366f1' : '#14b8a6' }};"></div>
                                </div>
                                <span class="font-mono font-bold" style="min-width:54px;text-align:right;">{{ number_format($vol, 0) }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $mat->is_active ? 'badge-green' : 'badge-gray' }}">
                                {{ $mat->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="empty-state">No materials found in this category.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const labels = @json($monthLabels);
    const scafData = @json($scaffoldingTrend);
    const formData = @json($formworkTrend);

    const makeChart = (elId, label, data, bg, border) => {
        const ctx = document.getElementById(elId);
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{ label, data, backgroundColor: bg, borderColor: border, borderWidth: 1.5, borderRadius: 6 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    };

    makeChart('viewerScaffoldingTrendChart', 'Scaffolding Volume', scafData, 'rgba(99,102,241,0.75)', '#6366f1');
    makeChart('viewerFormworkTrendChart', 'Formwork Volume', formData, 'rgba(20,184,166,0.75)', '#14b8a6');
});
</script>
@endpush
