@extends('layouts.app')
@section('page-title', 'Inventory Visual Dashboard')
@section('page-subtitle', 'Real-Time Approved Stock, Site Breakdown, Rental & M² Coverage Charts')

@section('topbar-actions')
    <a href="{{ route('reports.company-balance') }}" class="btn btn-outline btn-sm">
        <i data-lucide="table-2" style="width:14px;height:14px;"></i> Company Balance Sheet
    </a>
    <a href="{{ route('reports.cost-summary') }}" class="btn btn-primary btn-sm">
        <i data-lucide="file-spreadsheet" style="width:14px;height:14px;"></i> COST Summary
    </a>
@endsection

@section('content')
<div class="fade-in" style="display:flex;flex-direction:column;gap:22px;">
    {{-- Filter Controls Bar --}}
    <div class="card" style="padding:16px 20px;">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:14px;align-items:end;">
            <div>
                <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">2. Material Comparison</label>
                <select name="material_id" class="form-control" style="min-width:220px;padding:6px 10px;">
                    @foreach($materialOptions as $m)
                        <option value="{{ $m->id }}" {{ $selectedMaterialId === $m->id ? 'selected' : '' }}>
                            [{{ $m->category }}] {{ $m->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">3. Site Breakdown</label>
                <select name="site_id" class="form-control" style="min-width:220px;padding:6px 10px;">
                    @foreach($siteOptions as $s)
                        <option value="{{ $s->id }}" {{ $selectedSiteId === $s->id ? 'selected' : '' }}>
                            [{{ $s->code }}] {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">4. Revenue Month</label>
                <select name="period" class="form-control" style="min-width:160px;padding:6px 10px;">
                    @foreach($periodOptions as $ym => $lbl)
                        <option value="{{ $ym }}" {{ $billingPeriod === $ym ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">5. M² Filter</label>
                <select name="m2_filter" class="form-control" style="min-width:160px;padding:6px 10px;">
                    <option value="active_only" {{ $m2Filter === 'active_only' ? 'selected' : '' }}>Sites with M² data</option>
                    <option value="all" {{ $m2Filter === 'all' ? 'selected' : '' }}>All active sites</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Update Charts</button>
        </form>
    </div>

    {{-- Chart 1: Total Company Inventory --}}
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">1. Total Company Inventory — All Materials</div>
                <div class="card-subtitle">Aggregate stock per material across all sites (excluding in-maintenance &amp; WIP)</div>
            </div>
        </div>
        <div class="card-body" style="height:360px;">
            <canvas id="viewerCompanyTotalsChart"></canvas>
        </div>
    </div>

    {{-- Chart 2: Stock Balance by Site — Per Material --}}
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">2. Stock Balance by Site — {{ $selectedMaterial?->name ?? 'Selected Material' }}</div>
                <div class="card-subtitle">Comparing stock held across all active sites</div>
            </div>
        </div>
        <div class="card-body" style="height:340px;">
            <canvas id="viewerByMaterialChart"></canvas>
        </div>
    </div>

    {{-- Chart 3: Material Breakdown by Site --}}
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">3. Material Breakdown — [{{ $selectedSite?->code ?? 'Site' }}] {{ $selectedSite?->name ?? '' }}</div>
                <div class="card-subtitle">Exact stock profile of the selected site</div>
            </div>
        </div>
        <div class="card-body" style="height:460px;">
            <canvas id="viewerBySiteChart"></canvas>
        </div>
    </div>

    {{-- Chart 4 & Chart 5 --}}
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">4. Monthly Rental Revenue by Site ({{ $billingPeriod }})</div>
                    <div class="card-subtitle">ETB billed per project site (incl. VAT)</div>
                </div>
            </div>
            <div class="card-body" style="height:320px;">
                @if(empty($revenueLabels))
                    <div class="empty-state">No rental billing records for {{ $billingPeriod }}.</div>
                @else
                    <canvas id="viewerRevenueBySiteChart"></canvas>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">5. Scaffolding Area Coverage (M²) by Site</div>
                    <div class="card-subtitle">Approved net M² coverage for CHS, H-Frame, Pin Lock &amp; Props</div>
                </div>
            </div>
            <div class="card-body" style="height:320px;">
                @if(empty($m2Labels) || empty($m2Datasets))
                    <div class="empty-state">No M² coverage entries recorded yet.</div>
                @else
                    <canvas id="viewerM2CoverageChart"></canvas>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const palette = ['#6366f1','#10b981','#f59e0b','#06b6d4','#8b5cf6','#ec4899','#3b82f6','#14b8a6','#f97316','#84cc16'];

    const c1 = document.getElementById('viewerCompanyTotalsChart');
    if (c1) {
        const labels1 = @json($companyLabels);
        new Chart(c1, {
            type: 'bar',
            data: {
                labels: labels1,
                datasets: [{
                    label: 'Total Company Stock',
                    data: @json($companyData),
                    backgroundColor: labels1.map((_, i) => palette[i % palette.length]),
                    borderRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { maxRotation: 45, minRotation: 20, font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    }

    const c2 = document.getElementById('viewerByMaterialChart');
    if (c2) {
        const data2 = @json($byMaterialData);
        new Chart(c2, {
            type: 'bar',
            data: {
                labels: @json($byMaterialLabels),
                datasets: [{
                    label: @json($selectedMaterial?->name ?? 'Material'),
                    data: data2,
                    backgroundColor: data2.map(v => v > 0 ? '#6366f1' : 'rgba(203,213,225,0.4)'),
                    borderRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { ticks: { maxRotation: 50, minRotation: 25, font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    }

    const c3 = document.getElementById('viewerBySiteChart');
    if (c3) {
        const data3 = @json($bySiteData);
        new Chart(c3, {
            type: 'bar',
            data: {
                labels: @json($bySiteLabels),
                datasets: [{
                    label: 'Current Stock Balance',
                    data: data3,
                    backgroundColor: data3.map(v => v > 0 ? '#10b981' : 'rgba(203,213,225,0.35)'),
                    borderRadius: 4,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } },
                    y: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }

    const c4 = document.getElementById('viewerRevenueBySiteChart');
    if (c4) {
        new Chart(c4, {
            type: 'bar',
            data: {
                labels: @json($revenueLabels),
                datasets: [{
                    label: 'Monthly Rental Revenue (ETB)',
                    data: @json($revenueData),
                    backgroundColor: '#f59e0b',
                    borderColor: '#d97706',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    }

    const c5 = document.getElementById('viewerM2CoverageChart');
    if (c5) {
        new Chart(c5, {
            type: 'bar',
            data: {
                labels: @json($m2Labels),
                datasets: @json($m2Datasets)
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    }
});
</script>
@endpush
