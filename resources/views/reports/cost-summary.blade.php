@extends('layouts.app')
@section('page-title', 'Cost Summary Report')
@section('page-subtitle', 'Period: ' . $period . ' · Balances as of ' . $asOfDate)

@section('topbar-actions')
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="month" name="period" value="{{ $period }}" class="form-control" style="width:155px;padding:6px 10px;">
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--text-secondary);cursor:pointer;">
            <input type="hidden" name="include_internal" value="0">
            <input type="checkbox" name="include_internal" value="1" {{ $includeInternal ? 'checked' : '' }} onchange="this.form.submit()">
            Include Internal Stores
        </label>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
@endsection

@section('content')
{{-- ── Formula Banner ──────────────────────────────────── --}}
<div class="card fade-in" style="margin-bottom:20px;padding:12px 18px;border-left:4px solid var(--accent-green);">
    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;font-size:12px;">
        <span class="badge badge-green">FIXED-ASSET FORMULA</span>
        <span><strong>Asset Value</strong> = Qty × Unit Cost</span>
        <span><strong>Monthly Depr.</strong> = Asset Value ÷ (Useful Life × 12)</span>
        <span><strong>Daily Depr.</strong> = Asset Value ÷ (Useful Life × 12 × 30)</span>
        <span><strong>Monthly Total</strong> = Monthly Depr. + 15% VAT</span>
    </div>
</div>

{{-- ── 5 KPI Summary Cards ─────────────────────────────── --}}
<div class="stats-grid fade-in" style="margin-bottom:20px;">
    <div class="stat-card purple">
        <div class="stat-icon purple"><i data-lucide="layers" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Total Asset Value ({{ $period }})</div>
        <div class="stat-value" style="font-size:18px;">ETB {{ number_format($activeTotals['asset_value'], 2) }}</div>
        <div class="stat-sub">{{ number_format($activeTotals['total_units'], 0) }} units across {{ $activeTotals['sites_count'] }} sites</div>
    </div>

    <div class="stat-card blue">
        <div class="stat-icon blue"><i data-lucide="calculator" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Monthly Depreciation Cost</div>
        <div class="stat-value" style="font-size:18px;">ETB {{ number_format($activeTotals['monthly_depreciation'], 2) }}</div>
        <div class="stat-sub">Asset Value ÷ (Useful Life × 12)</div>
    </div>

    <div class="stat-card amber">
        <div class="stat-icon amber"><i data-lucide="percent" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">15% VAT</div>
        <div class="stat-value" style="font-size:18px;">ETB {{ number_format($activeTotals['vat_amount'], 2) }}</div>
        <div class="stat-sub">Monthly Cost × 15%</div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green"><i data-lucide="circle-dollar-sign" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">Monthly Grand Total</div>
        <div class="stat-value" style="font-size:18px;">ETB {{ number_format($activeTotals['grand_total_cost'], 2) }}</div>
        <div class="stat-sub">Monthly Cost + 15% VAT</div>
    </div>

    <div class="stat-card teal">
        <div class="stat-icon teal"><i data-lucide="trending-up" style="width:20px;height:20px;"></i></div>
        <div class="stat-label">6-Month Overall Scaffolding</div>
        <div class="stat-value" style="font-size:18px;">ETB {{ number_format($cumulativeGrandTotal, 2) }}</div>
        <div class="stat-sub">All sites combined (6 mos incl. VAT)</div>
    </div>
</div>

{{-- ── All-Sites Cost Rollup Table ─────────────────────── --}}
<div class="card fade-in-2" style="margin-bottom:20px;">
    <div class="card-header">
        <div>
            <div class="card-title">Cost Summary Rollup per Site — {{ $period }}</div>
            <div class="card-subtitle">Click <strong>View Items</strong> on any site to inspect its itemized material ETB breakdown</div>
        </div>
        @if($selectedSite)
            <a href="{{ route('reports.cost-summary', ['period' => $period, 'include_internal' => $includeInternal ? 1 : 0]) }}" class="btn btn-outline btn-sm">
                Close Breakdown ({{ $selectedSite->site_code }})
            </a>
        @endif
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Site Code</th>
                    <th>Site / Project</th>
                    <th>Type</th>
                    <th class="text-right">Materials</th>
                    <th class="text-right">Asset Value (ETB)</th>
                    <th class="text-right">Monthly Depr. (ETB)</th>
                    <th class="text-right">15% VAT (ETB)</th>
                    <th class="text-right">Monthly Total (ETB)</th>
                    <th class="text-right">Breakdown</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visibleSites as $row)
                    @php $isSelected = $selectedSite && $selectedSite->site_id === $row->site_id; @endphp
                    <tr style="{{ $isSelected ? 'background:rgba(99,102,241,0.10);' : '' }}">
                        <td><span class="badge {{ $row->is_internal ? 'badge-green' : 'badge-blue' }}">{{ $row->site_code }}</span></td>
                        <td style="font-weight:600;">
                            {{ $row->site_name }}
                            @if($row->client)
                                <div style="font-size:11px;color:var(--text-muted);">{{ $row->client }}</div>
                            @endif
                        </td>
                        <td style="font-size:12px;color:var(--text-secondary);">{{ $row->type_label }}</td>
                        <td class="text-right font-mono">{{ $row->materials_count }} ({{ number_format($row->total_units, 0) }})</td>
                        <td class="text-right font-mono">{{ number_format($row->total_asset_value, 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($row->monthly_depreciation, 2) }}</td>
                        <td class="text-right font-mono text-amber">{{ number_format($row->vat_amount, 2) }}</td>
                        <td class="text-right font-mono font-bold text-green">{{ number_format($row->grand_total_cost, 2) }}</td>
                        <td class="text-right">
                            <a href="{{ route('reports.cost-summary', ['period' => $period, 'include_internal' => $includeInternal ? 1 : 0, 'site_id' => $isSelected ? null : $row->site_id]) }}"
                               class="btn btn-sm {{ $isSelected ? 'btn-primary' : 'btn-outline' }}">
                                {{ $isSelected ? 'Hide' : 'View Items' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state">No site cost data for {{ $period }}.</td></tr>
                @endforelse
            </tbody>
            @if($visibleSites->isNotEmpty())
                <tfoot>
                    <tr style="background:var(--user-bg);border-top:2px solid var(--border);">
                        <td colspan="4" style="padding:12px 16px;font-weight:700;text-align:right;">PROJECT SITES SUBTOTAL ({{ $projectTotals['sites_count'] }} active)</td>
                        <td class="text-right font-mono font-bold">{{ number_format($projectTotals['asset_value'], 2) }}</td>
                        <td class="text-right font-mono font-bold">{{ number_format($projectTotals['monthly_depreciation'], 2) }}</td>
                        <td class="text-right font-mono font-bold text-amber">{{ number_format($projectTotals['vat_amount'], 2) }}</td>
                        <td class="text-right font-mono font-bold text-green">{{ number_format($projectTotals['grand_total_cost'], 2) }}</td>
                        <td></td>
                    </tr>
                    @if($includeInternal)
                        <tr style="background:var(--user-bg);">
                            <td colspan="4" style="padding:12px 16px;font-weight:700;text-align:right;color:var(--text-secondary);">INTERNAL STORES &amp; PRODUCTION ({{ $internalTotals['sites_count'] }} active)</td>
                            <td class="text-right font-mono font-bold">{{ number_format($internalTotals['asset_value'], 2) }}</td>
                            <td class="text-right font-mono font-bold">{{ number_format($internalTotals['monthly_depreciation'], 2) }}</td>
                            <td class="text-right font-mono font-bold text-amber">{{ number_format($internalTotals['vat_amount'], 2) }}</td>
                            <td class="text-right font-mono font-bold text-green">{{ number_format($internalTotals['grand_total_cost'], 2) }}</td>
                            <td></td>
                        </tr>
                        <tr style="background:rgba(16,185,129,0.12);border-top:2px solid var(--accent-green);">
                            <td colspan="4" style="padding:14px 16px;font-weight:800;text-align:right;">OVERALL COMPANY SCAFFOLDING TOTAL ({{ $period }})</td>
                            <td class="text-right font-mono font-bold">ETB {{ number_format($overallTotals['asset_value'], 2) }}</td>
                            <td class="text-right font-mono font-bold">ETB {{ number_format($overallTotals['monthly_depreciation'], 2) }}</td>
                            <td class="text-right font-mono font-bold text-amber">ETB {{ number_format($overallTotals['vat_amount'], 2) }}</td>
                            <td class="text-right font-mono font-bold text-green" style="font-size:14px;">ETB {{ number_format($overallTotals['grand_total_cost'], 2) }}</td>
                            <td></td>
                        </tr>
                    @endif
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- ── Selected Site Itemized Material Breakdown ─────────── --}}
@if($selectedSite)
<div class="card fade-in-2" style="margin-bottom:20px;border:2px solid var(--primary);">
    <div class="card-header">
        <div>
            <div class="card-title">Itemized Breakdown — [{{ $selectedSite->site_code }}] {{ $selectedSite->site_name }} ({{ $period }})</div>
            <div class="card-subtitle">Asset Value = Qty × Unit Cost · Monthly Cost = Asset Value ÷ (Useful Life × 12)</div>
        </div>
        <a href="{{ route('sites.show', $selectedSite->site_id) }}" class="btn btn-primary btn-sm">Open Site Details</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Material</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Cost</th>
                    <th class="text-right">Life</th>
                    <th class="text-right">Asset Value (ETB)</th>
                    <th class="text-right">Daily Depr.</th>
                    <th class="text-right">Monthly Cost</th>
                    <th class="text-right">15% VAT</th>
                    <th class="text-right">Monthly Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($selectedSite->items as $item)
                <tr>
                    <td class="font-mono" style="color:var(--text-muted);">{{ $item->item_code }}</td>
                    <td style="font-weight:600;">{{ $item->name }}</td>
                    <td class="text-right font-mono">{{ number_format($item->qty, 2) }} {{ $item->unit_of_measure }}</td>
                    <td class="text-right font-mono">{{ number_format($item->unit_cost, 2) }}</td>
                    <td class="text-right font-mono">{{ $item->useful_life_years }} yrs</td>
                    <td class="text-right font-mono">{{ number_format($item->asset_value, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($item->daily_depreciation, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($item->monthly_depreciation, 2) }}</td>
                    <td class="text-right font-mono text-amber">{{ number_format($item->vat_amount, 2) }}</td>
                    <td class="text-right font-mono font-bold text-green">{{ number_format($item->grand_total_cost, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="empty-state">No materials held at this site as of {{ $asOfDate }}.</td></tr>
                @endforelse
            </tbody>
            @if($selectedSite->items->isNotEmpty())
            <tfoot>
                <tr style="background:rgba(99,102,241,0.08);border-top:2px solid var(--primary);">
                    <td colspan="5" style="padding:12px 16px;font-weight:800;text-align:right;">SITE TOTAL ({{ $selectedSite->site_code }})</td>
                    <td class="text-right font-mono font-bold">ETB {{ number_format($selectedSite->total_asset_value, 2) }}</td>
                    <td class="text-right font-mono font-bold">ETB {{ number_format($selectedSite->daily_depreciation, 2) }}</td>
                    <td class="text-right font-mono font-bold">ETB {{ number_format($selectedSite->monthly_depreciation, 2) }}</td>
                    <td class="text-right font-mono font-bold text-amber">ETB {{ number_format($selectedSite->vat_amount, 2) }}</td>
                    <td class="text-right font-mono font-bold text-green">ETB {{ number_format($selectedSite->grand_total_cost, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ── 6-Month Overall Company Scaffolding Summary ─────── --}}
<div class="card fade-in-3">
    <div class="card-header">
        <div>
            <div class="card-title">Overall Company Scaffolding Summary Across Months (Last 6 Months ending {{ $period }})</div>
            <div class="card-subtitle">All active project sites and internal stores combined per month</div>
        </div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Billing Month</th>
                    <th class="text-right">Active Sites</th>
                    <th class="text-right">Total Asset Value (ETB)</th>
                    <th class="text-right">Project Sites incl. VAT</th>
                    <th class="text-right">Internal Stores incl. VAT</th>
                    <th class="text-right">Monthly Depr. (ETB)</th>
                    <th class="text-right">15% VAT (ETB)</th>
                    <th class="text-right">Overall Month Total (ETB)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyTrend as $mRow)
                <tr style="{{ $mRow->period === $period ? 'background:rgba(16,185,129,0.08);font-weight:600;' : '' }}">
                    <td>{{ $mRow->label }} <span class="font-mono" style="color:var(--text-muted);">({{ $mRow->period }})</span></td>
                    <td class="text-right font-mono">{{ $mRow->active_sites }}</td>
                    <td class="text-right font-mono">{{ number_format($mRow->total_asset_value, 2) }}</td>
                    <td class="text-right font-mono text-blue">{{ number_format($mRow->project_grand_total, 2) }}</td>
                    <td class="text-right font-mono" style="color:var(--text-muted);">{{ number_format($mRow->internal_grand_total, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($mRow->monthly_depreciation, 2) }}</td>
                    <td class="text-right font-mono text-amber">{{ number_format($mRow->vat_amount, 2) }}</td>
                    <td class="text-right font-mono font-bold text-green">{{ number_format($mRow->grand_total_cost, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:rgba(16,185,129,0.12);border-top:2px solid var(--accent-green);">
                    <td colspan="5" style="padding:14px 16px;font-weight:800;text-align:right;">6-MONTH OVERALL SCAFFOLDING TOTAL</td>
                    <td class="text-right font-mono font-bold">ETB {{ number_format($cumulativeAssetDepr, 2) }}</td>
                    <td class="text-right font-mono font-bold text-amber">ETB {{ number_format($cumulativeVat, 2) }}</td>
                    <td class="text-right font-mono font-bold text-green" style="font-size:14px;">ETB {{ number_format($cumulativeGrandTotal, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
