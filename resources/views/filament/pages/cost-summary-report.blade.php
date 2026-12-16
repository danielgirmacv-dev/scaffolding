<x-filament-panels::page>
    <style>
        .cs-wrap {
            --cs-indigo: #4f46e5;
            --cs-emerald: #059669;
            --cs-amber: #d97706;
            --cs-blue: #2563eb;
            --cs-slate: #475569;
            --cs-border: #e2e8f0;
            --cs-surface: #ffffff;
            --cs-subtle: #f8fafc;
            --cs-text: #0f172a;
            --cs-muted: #64748b;
            --cs-radius: 14px;
            --cs-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .dark .cs-wrap {
            --cs-border: #334155;
            --cs-surface: #1e293b;
            --cs-subtle: #0f172a;
            --cs-text: #f8fafc;
            --cs-muted: #94a3b8;
            --cs-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        /* Hero / Control Panel */
        .cs-hero {
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius);
            box-shadow: var(--cs-shadow);
            padding: 18px 22px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .cs-hero-top {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            justify-content: space-between;
        }
        .cs-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
        }
        .cs-field {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .cs-field-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cs-muted);
        }
        .cs-month-input {
            border-radius: 9px;
            border: 1px solid var(--cs-border);
            background: var(--cs-subtle);
            color: var(--cs-text);
            font-size: 13px;
            font-weight: 600;
            padding: 7px 12px;
        }
        .cs-toggle {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 13px;
            border-radius: 999px;
            background: var(--cs-subtle);
            border: 1px solid var(--cs-border);
            font-size: 12px;
            font-weight: 600;
            color: var(--cs-text);
            cursor: pointer;
            user-select: none;
        }
        .cs-meta-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .cs-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: var(--cs-subtle);
            border: 1px solid var(--cs-border);
            color: var(--cs-muted);
        }
        .cs-pill strong { color: var(--cs-text); }

        .cs-formula-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 20px;
            padding: 11px 15px;
            border-radius: 10px;
            background: linear-gradient(90deg, rgba(16, 185, 129, 0.10), rgba(79, 70, 229, 0.08));
            border: 1px solid rgba(16, 185, 129, 0.28);
            font-size: 12px;
            color: var(--cs-text);
        }
        .cs-formula-tag {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 3px 8px;
            border-radius: 6px;
            background: #059669;
            color: #ffffff;
        }
        .cs-formula-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .cs-formula-item code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 5px;
            background: rgba(15, 23, 42, 0.06);
        }
        .dark .cs-formula-item code {
            background: rgba(255, 255, 255, 0.08);
        }

        /* KPI Grid */
        .cs-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }
        .cs-kpi {
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-top: 4px solid transparent;
            border-radius: var(--cs-radius);
            box-shadow: var(--cs-shadow);
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .cs-kpi.indigo { border-top-color: var(--cs-indigo); }
        .cs-kpi.slate  { border-top-color: var(--cs-slate); }
        .cs-kpi.amber  { border-top-color: var(--cs-amber); }
        .cs-kpi.green  { border-top-color: var(--cs-emerald); }
        .cs-kpi.blue   { border-top-color: var(--cs-blue); }

        .cs-kpi-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .cs-kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cs-muted);
        }
        .cs-kpi-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--cs-subtle);
            color: var(--cs-muted);
            border: 1px solid var(--cs-border);
        }
        .cs-kpi-value {
            font-size: 22px;
            font-weight: 800;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
            color: var(--cs-text);
            line-height: 1.2;
        }
        .cs-kpi.indigo .cs-kpi-value { color: #4338ca; }
        .cs-kpi.amber  .cs-kpi-value { color: #b45309; }
        .cs-kpi.green  .cs-kpi-value { color: #047857; }
        .cs-kpi.blue   .cs-kpi-value { color: #1d4ed8; }
        .dark .cs-kpi.indigo .cs-kpi-value { color: #a5b4fc; }
        .dark .cs-kpi.amber  .cs-kpi-value { color: #fcd34d; }
        .dark .cs-kpi.green  .cs-kpi-value { color: #6ee7b7; }
        .dark .cs-kpi.blue   .cs-kpi-value { color: #93c5fd; }

        .cs-kpi-sub {
            font-size: 12px;
            color: var(--cs-muted);
        }

        /* Card & Table */
        .cs-card {
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius);
            box-shadow: var(--cs-shadow);
            overflow: hidden;
        }
        .cs-card.highlight {
            border: 2px solid #6366f1;
        }
        .cs-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid var(--cs-border);
            background: var(--cs-subtle);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .cs-card.highlight .cs-card-header {
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.12), rgba(79, 70, 229, 0.04));
        }
        .cs-card-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--cs-text);
        }
        .cs-card-sub {
            font-size: 12px;
            color: var(--cs-muted);
            margin-top: 2px;
        }
        .cs-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .cs-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 12.5px;
        }
        .cs-table thead th {
            padding: 11px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cs-muted);
            background: var(--cs-subtle);
            border-bottom: 1px solid var(--cs-border);
            white-space: nowrap;
        }
        .cs-table tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--cs-border);
            vertical-align: middle;
        }
        .cs-row {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .cs-row:hover {
            background: rgba(99, 102, 241, 0.04);
        }
        .cs-row.selected {
            background: rgba(99, 102, 241, 0.10);
        }
        .cs-num {
            text-align: right;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .cs-center { text-align: center; }

        /* Badges & Bars */
        .cs-code-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 7px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 800;
            border: 1px solid transparent;
        }
        .cs-type-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }
        .cs-bar-track {
            width: 100%;
            height: 5px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
            margin-top: 5px;
            overflow: hidden;
        }
        .cs-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #4f46e5, #059669);
        }

        .cs-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 700;
            border: 1px solid var(--cs-border);
            background: var(--cs-subtle);
            color: var(--cs-text);
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cs-btn:hover { border-color: #6366f1; color: #4f46e5; }
        .cs-btn.active { background: #4f46e5; border-color: #4f46e5; color: #ffffff; }
        .cs-btn.primary { background: #4f46e5; border-color: #4f46e5; color: #ffffff; }
        .cs-btn.primary:hover { background: #4338ca; color: #ffffff; }

        .cs-tfoot-row td {
            padding: 12px 14px;
            font-weight: 800;
            font-size: 12px;
            background: var(--cs-subtle);
            border-top: 1px solid var(--cs-border);
        }
        .cs-tfoot-grand td {
            padding: 14px 14px;
            font-weight: 900;
            font-size: 13px;
            background: rgba(16, 185, 129, 0.12);
            border-top: 2px solid #10b981;
            color: var(--cs-text);
        }
    </style>

    @php
        $maxSiteAsset = max(1.0, (float) $visibleSites->max('total_asset_value'));
        $maxMonthGrand = max(1.0, (float) $monthlyTrend->max('grand_total_cost'));
    @endphp

    <div class="cs-wrap">
        {{-- Top Control Bar & Formula Strip --}}
        <div class="cs-hero">
            <div class="cs-hero-top">
                <div class="cs-controls">
                    <div class="cs-field">
                        <label class="cs-field-label">Billing Month</label>
                        <input type="month" wire:model.live="period" class="cs-month-input">
                    </div>

                    <label class="cs-toggle">
                        <input type="checkbox" wire:model.live="includeInternal" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>Include Central Store, Sub-Stores &amp; Production</span>
                    </label>
                </div>

                <div class="cs-meta-pills">
                    <span class="cs-pill">Balances As Of: <strong>{{ $asOfDate }}</strong></span>
                    <span class="cs-pill">VAT Rate: <strong>15.00%</strong></span>
                    <span class="cs-pill">Currency: <strong>ETB</strong></span>
                    <span class="cs-pill">Active Sites: <strong>{{ $activeTotals['sites_count'] }}</strong></span>
                </div>
            </div>

            <div class="cs-formula-bar">
                <span class="cs-formula-tag">Cost Formula</span>
                <span class="cs-formula-item"><strong>Asset Value</strong> <code>Qty × Unit Cost</code></span>
                <span class="cs-formula-item"><strong>Monthly Depr.</strong> <code>Asset Value ÷ (Useful Life × 12)</code></span>
                <span class="cs-formula-item"><strong>Daily Depr.</strong> <code>Asset Value ÷ (Useful Life × 12 × 30)</code></span>
                <span class="cs-formula-item"><strong>Monthly Total</strong> <code>Monthly Depr. + 15% VAT</code></span>
            </div>
        </div>

        {{-- 5 Executive KPI Cards --}}
        <div class="cs-kpi-grid">
            <div class="cs-kpi indigo">
                <div class="cs-kpi-head">
                    <span class="cs-kpi-label">Total Asset Value</span>
                    <span class="cs-kpi-badge">{{ $period }}</span>
                </div>
                <div class="cs-kpi-value">ETB {{ number_format($activeTotals['asset_value'], 2) }}</div>
                <div class="cs-kpi-sub">{{ number_format($activeTotals['total_units'], 0) }} units across {{ $activeTotals['sites_count'] }} active sites</div>
            </div>

            <div class="cs-kpi slate">
                <div class="cs-kpi-head">
                    <span class="cs-kpi-label">Monthly Depreciation Cost</span>
                    <span class="cs-kpi-badge">÷ (Life × 12)</span>
                </div>
                <div class="cs-kpi-value">ETB {{ number_format($activeTotals['monthly_depreciation'], 2) }}</div>
                <div class="cs-kpi-sub">Straight-line fixed asset recovery</div>
            </div>

            <div class="cs-kpi amber">
                <div class="cs-kpi-head">
                    <span class="cs-kpi-label">15% VAT</span>
                    <span class="cs-kpi-badge">Tax</span>
                </div>
                <div class="cs-kpi-value">ETB {{ number_format($activeTotals['vat_amount'], 2) }}</div>
                <div class="cs-kpi-sub">Monthly Depreciation × 15%</div>
            </div>

            <div class="cs-kpi green">
                <div class="cs-kpi-head">
                    <span class="cs-kpi-label">Monthly Grand Total</span>
                    <span class="cs-kpi-badge">Incl. VAT</span>
                </div>
                <div class="cs-kpi-value">ETB {{ number_format($activeTotals['grand_total_cost'], 2) }}</div>
                <div class="cs-kpi-sub">Total scaffolding cost for {{ $period }}</div>
            </div>

            <div class="cs-kpi blue">
                <div class="cs-kpi-head">
                    <span class="cs-kpi-label">6-Month Overall Scaffolding</span>
                    <span class="cs-kpi-badge">Cumulative</span>
                </div>
                <div class="cs-kpi-value">ETB {{ number_format($cumulativeGrandTotal, 2) }}</div>
                <div class="cs-kpi-sub">All sites combined over 6 months (incl. VAT)</div>
            </div>
        </div>

        {{-- Maximized Site Cost Rollup Table --}}
        <div class="cs-card">
            <div class="cs-card-header">
                <div>
                    <div class="cs-card-title">Scaffolding Cost Summary Rollup by Site — {{ $period }}</div>
                    <div class="cs-card-sub">Click any site row or <strong>View Items</strong> to inspect its itemized material quantities, unit cost, depreciation, and VAT.</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <span class="cs-pill">Showing <strong>{{ count($visibleSites) }}</strong> locations</span>
                    @if($selectedSite)
                        <button type="button" wire:click="$set('selectedSiteId', null)" class="cs-btn">
                            Close Breakdown ({{ $selectedSite->site_code }})
                        </button>
                    @endif
                </div>
            </div>

            <div class="cs-table-wrap">
                <table class="cs-table">
                    <thead>
                        <tr>
                            <th>Site Code</th>
                            <th>Site / Project Name</th>
                            <th>Classification</th>
                            <th class="cs-center">Materials</th>
                            <th class="cs-num">Asset Value (ETB)</th>
                            <th class="cs-num">Monthly Depr. (ETB)</th>
                            <th class="cs-num">15% VAT (ETB)</th>
                            <th class="cs-num">Monthly Total (ETB)</th>
                            <th class="cs-center">Breakdown</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visibleSites as $row)
                            @php
                                $isSelected = $selectedSite && $selectedSite->site_id === $row->site_id;
                                $sharePct = $activeTotals['asset_value'] > 0 ? round(($row->total_asset_value / $activeTotals['asset_value']) * 100, 1) : 0;
                                $barWidth = min(100, round(($row->total_asset_value / $maxSiteAsset) * 100, 1));
                                $typeStyle = match (true) {
                                    str_contains($row->type_label, 'Central') => 'background:#d1fae5;color:#065f46;border-color:#34d399;',
                                    str_contains($row->type_label, 'Sub-Store') => 'background:#fef3c7;color:#92400e;border-color:#fbbf24;',
                                    str_contains($row->type_label, 'Production') => 'background:#f3e8ff;color:#6b21a8;border-color:#c084fc;',
                                    str_contains($row->type_label, 'Out-of-Addis') => 'background:#ffe4e6;color:#9f1239;border-color:#fb7185;',
                                    default => 'background:#dbeafe;color:#1e40af;border-color:#60a5fa;',
                                };
                            @endphp
                            <tr wire:click="selectSite({{ $row->site_id }})" class="cs-row {{ $isSelected ? 'selected' : '' }}">
                                <td>
                                    <span class="cs-code-badge" style="{{ $typeStyle }}">{{ $row->site_code }}</span>
                                </td>
                                <td>
                                    <div style="font-weight:700;color:var(--cs-text);">{{ $row->site_name }}</div>
                                    @if($row->client)
                                        <div style="font-size:11px;color:var(--cs-muted);">{{ $row->client }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="cs-type-badge" style="{{ $typeStyle }}">{{ $row->type_label }}</span>
                                </td>
                                <td class="cs-center">
                                    <div style="font-weight:800;color:var(--cs-text);">{{ $row->materials_count }}</div>
                                    <div style="font-size:10.5px;color:var(--cs-muted);">{{ number_format($row->total_units, 0) }} qty</div>
                                </td>
                                <td class="cs-num" style="min-width:170px;">
                                    <div style="font-weight:700;color:#4338ca;">{{ number_format($row->total_asset_value, 2) }}</div>
                                    <div style="display:flex;align-items:center;justify-content:flex-end;gap:6px;margin-top:3px;">
                                        <div class="cs-bar-track" style="max-width:90px;margin-top:0;">
                                            <div class="cs-bar-fill" style="width:{{ $barWidth }}%;"></div>
                                        </div>
                                        <span style="font-size:10px;color:var(--cs-muted);">{{ $sharePct }}%</span>
                                    </div>
                                </td>
                                <td class="cs-num" style="font-weight:600;color:var(--cs-text);">{{ number_format($row->monthly_depreciation, 2) }}</td>
                                <td class="cs-num" style="color:#d97706;">{{ number_format($row->vat_amount, 2) }}</td>
                                <td class="cs-num" style="font-weight:800;color:#059669;">{{ number_format($row->grand_total_cost, 2) }}</td>
                                <td class="cs-center">
                                    <span class="cs-btn {{ $isSelected ? 'active' : '' }}">
                                        {{ $isSelected ? 'Hide Items' : 'View Items' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="cs-center" style="padding:36px;color:var(--cs-muted);">
                                    No sites or inventory balances found for {{ $period }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($visibleSites) > 0)
                        <tfoot>
                            <tr class="cs-tfoot-row">
                                <td colspan="4" style="text-align:right;text-transform:uppercase;color:#1d4ed8;">Project Sites Subtotal ({{ $projectTotals['sites_count'] }} active):</td>
                                <td class="cs-num" style="color:#4338ca;">{{ number_format($projectTotals['asset_value'], 2) }}</td>
                                <td class="cs-num">{{ number_format($projectTotals['monthly_depreciation'], 2) }}</td>
                                <td class="cs-num" style="color:#d97706;">{{ number_format($projectTotals['vat_amount'], 2) }}</td>
                                <td class="cs-num" style="color:#059669;">{{ number_format($projectTotals['grand_total_cost'], 2) }}</td>
                                <td></td>
                            </tr>
                            @if($includeInternal)
                                <tr class="cs-tfoot-row">
                                    <td colspan="4" style="text-align:right;text-transform:uppercase;color:var(--cs-muted);">Internal Stores &amp; Production Subtotal ({{ $internalTotals['sites_count'] }} active):</td>
                                    <td class="cs-num" style="color:#4338ca;">{{ number_format($internalTotals['asset_value'], 2) }}</td>
                                    <td class="cs-num">{{ number_format($internalTotals['monthly_depreciation'], 2) }}</td>
                                    <td class="cs-num" style="color:#d97706;">{{ number_format($internalTotals['vat_amount'], 2) }}</td>
                                    <td class="cs-num" style="color:#059669;">{{ number_format($internalTotals['grand_total_cost'], 2) }}</td>
                                    <td></td>
                                </tr>
                                <tr class="cs-tfoot-grand">
                                    <td colspan="4" style="text-align:right;text-transform:uppercase;">OVERALL COMPANY SCAFFOLDING TOTAL ({{ $period }}):</td>
                                    <td class="cs-num" style="color:#4338ca;">ETB {{ number_format($overallTotals['asset_value'], 2) }}</td>
                                    <td class="cs-num">ETB {{ number_format($overallTotals['monthly_depreciation'], 2) }}</td>
                                    <td class="cs-num" style="color:#b45309;">ETB {{ number_format($overallTotals['vat_amount'], 2) }}</td>
                                    <td class="cs-num" style="color:#047857;">ETB {{ number_format($overallTotals['grand_total_cost'], 2) }}</td>
                                    <td></td>
                                </tr>
                            @endif
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Selected Site Itemized Material Breakdown --}}
        @if($selectedSite)
            <div class="cs-card highlight">
                <div class="cs-card-header">
                    <div>
                        <div class="cs-card-title">Itemized Material Cost Breakdown — [{{ $selectedSite->site_code }}] {{ $selectedSite->site_name }} ({{ $period }})</div>
                        <div class="cs-card-sub">
                            <strong>Asset Value</strong> = Qty × Unit Cost &nbsp;|&nbsp; <strong>Monthly Cost</strong> = Asset Value ÷ (Useful Life × 12) &nbsp;|&nbsp; <strong>Total</strong> = Monthly Cost + 15% VAT
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <a href="{{ \App\Filament\Resources\SiteResource::getUrl('view', ['record' => $selectedSite->site_id]) }}" class="cs-btn primary">
                            Open Site Transactions
                        </a>
                        <button type="button" wire:click="$set('selectedSiteId', null)" class="cs-btn">
                            Close
                        </button>
                    </div>
                </div>

                <div class="cs-table-wrap">
                    <table class="cs-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Material Description</th>
                                <th class="cs-num">Qty on Site</th>
                                <th class="cs-num">Unit Cost (ETB)</th>
                                <th class="cs-center">Useful Life</th>
                                <th class="cs-num">Asset Value (ETB)</th>
                                <th class="cs-num">Daily Depr. (ETB)</th>
                                <th class="cs-num">Monthly Cost (ETB)</th>
                                <th class="cs-num">15% VAT (ETB)</th>
                                <th class="cs-num">Monthly Total (ETB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selectedSite->items as $item)
                                <tr class="cs-row">
                                    <td style="font-family:monospace;font-weight:700;color:var(--cs-muted);">{{ $item->item_code }}</td>
                                    <td style="font-weight:600;color:var(--cs-text);">{{ $item->name }}</td>
                                    <td class="cs-num" style="font-weight:700;">{{ number_format($item->qty, 2) }} <span style="font-size:10px;color:var(--cs-muted);">{{ $item->unit_of_measure }}</span></td>
                                    <td class="cs-num">{{ number_format($item->unit_cost, 2) }}</td>
                                    <td class="cs-center">{{ $item->useful_life_years }} yrs ({{ $item->useful_life_years * 12 }}m)</td>
                                    <td class="cs-num" style="font-weight:700;color:#4338ca;">{{ number_format($item->asset_value, 2) }}</td>
                                    <td class="cs-num" style="color:var(--cs-muted);">{{ number_format($item->daily_depreciation, 2) }}</td>
                                    <td class="cs-num" style="font-weight:600;">{{ number_format($item->monthly_depreciation, 2) }}</td>
                                    <td class="cs-num" style="color:#d97706;">{{ number_format($item->vat_amount, 2) }}</td>
                                    <td class="cs-num" style="font-weight:800;color:#059669;">{{ number_format($item->grand_total_cost, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="cs-center" style="padding:28px;color:var(--cs-muted);">
                                        This site held zero material balance as of {{ $asOfDate }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($selectedSite->items->isNotEmpty())
                            <tfoot>
                                <tr class="cs-tfoot-grand" style="background:rgba(99, 102, 241, 0.10);border-top-color:#6366f1;">
                                    <td colspan="5" style="text-align:right;text-transform:uppercase;">Site Total ({{ $selectedSite->site_code }}):</td>
                                    <td class="cs-num" style="color:#4338ca;">ETB {{ number_format($selectedSite->total_asset_value, 2) }}</td>
                                    <td class="cs-num">ETB {{ number_format($selectedSite->daily_depreciation, 2) }}</td>
                                    <td class="cs-num">ETB {{ number_format($selectedSite->monthly_depreciation, 2) }}</td>
                                    <td class="cs-num" style="color:#b45309;">ETB {{ number_format($selectedSite->vat_amount, 2) }}</td>
                                    <td class="cs-num" style="color:#047857;">ETB {{ number_format($selectedSite->grand_total_cost, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif

        {{-- 6-Month Overall Company Scaffolding Summary --}}
        <div class="cs-card">
            <div class="cs-card-header">
                <div>
                    <div class="cs-card-title">Overall Company Scaffolding Summary Across Months (Last 6 Months ending {{ $period }})</div>
                    <div class="cs-card-sub">Monthly depreciation cost across all active sites combined, 15% VAT, and cumulative multi-month scaffolding totals.</div>
                </div>
            </div>

            <div class="cs-table-wrap">
                <table class="cs-table">
                    <thead>
                        <tr>
                            <th>Billing Month</th>
                            <th class="cs-center">Active Sites</th>
                            <th class="cs-num">Total Asset Value (ETB)</th>
                            <th class="cs-num">Project Sites incl. VAT</th>
                            <th class="cs-num">Internal Stores incl. VAT</th>
                            <th class="cs-num">Monthly Depreciation (ETB)</th>
                            <th class="cs-num">15% VAT (ETB)</th>
                            <th class="cs-num">Overall Month Total (ETB)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($monthlyTrend as $mRow)
                            @php
                                $isCurrent = $mRow->period === $period;
                                $mBar = min(100, round(($mRow->grand_total_cost / $maxMonthGrand) * 100, 1));
                            @endphp
                            <tr class="cs-row {{ $isCurrent ? 'selected' : '' }}">
                                <td>
                                    <span style="font-weight:700;color:var(--cs-text);">{{ $mRow->label }}</span>
                                    <span style="font-family:monospace;font-size:11px;color:var(--cs-muted);margin-left:4px;">({{ $mRow->period }})</span>
                                    @if($isCurrent)
                                        <span class="cs-type-badge" style="background:#d1fae5;color:#065f46;margin-left:6px;font-size:10px;">Selected</span>
                                    @endif
                                </td>
                                <td class="cs-center" style="font-weight:700;">{{ $mRow->active_sites }}</td>
                                <td class="cs-num" style="color:#4338ca;font-weight:600;">{{ number_format($mRow->total_asset_value, 2) }}</td>
                                <td class="cs-num" style="color:#2563eb;">{{ number_format($mRow->project_grand_total, 2) }}</td>
                                <td class="cs-num" style="color:var(--cs-muted);">{{ number_format($mRow->internal_grand_total, 2) }}</td>
                                <td class="cs-num" style="font-weight:600;">{{ number_format($mRow->monthly_depreciation, 2) }}</td>
                                <td class="cs-num" style="color:#d97706;">{{ number_format($mRow->vat_amount, 2) }}</td>
                                <td class="cs-num" style="min-width:170px;">
                                    <div style="font-weight:800;color:#059669;">{{ number_format($mRow->grand_total_cost, 2) }}</div>
                                    <div class="cs-bar-track" style="max-width:120px;margin-left:auto;">
                                        <div class="cs-bar-fill" style="width:{{ $mBar }}%;"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="cs-tfoot-grand">
                            <td colspan="5" style="text-align:right;text-transform:uppercase;">6-Month Overall Scaffolding Cost Total:</td>
                            <td class="cs-num">ETB {{ number_format($cumulativeAssetDepr, 2) }}</td>
                            <td class="cs-num" style="color:#b45309;">ETB {{ number_format($cumulativeVat, 2) }}</td>
                            <td class="cs-num" style="color:#047857;">ETB {{ number_format($cumulativeGrandTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
