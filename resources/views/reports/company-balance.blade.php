@extends('layouts.app')
@section('page-title', 'Company Balance Matrix')
@section('page-subtitle', 'As of ' . $asOfDate)

@section('topbar-actions')
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="date" name="as_of" value="{{ $asOfDate }}" class="form-control" style="width:150px;padding:6px 10px;">
        <select name="category" class="form-control" style="width:150px;padding:6px 10px;">
            <option value="all" {{ $category === 'all' ? 'selected' : '' }}>All Categories</option>
            <option value="Scaffolding" {{ $category === 'Scaffolding' ? 'selected' : '' }}>Scaffolding</option>
            <option value="Formwork" {{ $category === 'Formwork' ? 'selected' : '' }}>Formwork</option>
        </select>
        <input type="text" name="search" value="{{ $search }}" placeholder="Search SKU / name..." class="form-control" style="width:170px;padding:6px 10px;">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
@endsection

@section('content')
<div class="card fade-in">
    <div class="card-header">
        <div>
            <div class="card-title">Cross-Site Stock Balance Matrix</div>
            <div class="card-subtitle">{{ $materials->count() }} materials across {{ $sites->count() }} sites · Click any site badge to view its stock &amp; transactions</div>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <span class="badge badge-green">Central Store</span>
            <span class="badge badge-blue">Project Site</span>
            <span class="badge badge-amber">Sub-Store</span>
            <span class="badge badge-purple">Production</span>
            <span class="badge badge-red">Out-of-Addis</span>
        </div>
    </div>

    <div class="table-wrapper" style="max-height:72vh;overflow:auto;">
        <table style="border-collapse:separate;border-spacing:0;">
            <thead>
                <tr>
                    <th style="position:sticky;left:0;top:0;z-index:30;background:var(--bg-card);width:115px;min-width:115px;max-width:115px;">Item Code</th>
                    <th style="position:sticky;left:115px;top:0;z-index:30;background:var(--bg-card);width:240px;min-width:240px;max-width:240px;box-shadow:4px 0 8px -2px rgba(0,0,0,0.12);">Material</th>
                    <th style="position:sticky;top:0;z-index:20;background:var(--bg-card);">UoM</th>
                    @foreach($sites as $site)
                        @php
                            $badgeClass = match (true) {
                                $site->isCentralStore() => 'badge-green',
                                $site->isSubStore() => 'badge-amber',
                                $site->isProduction() => 'badge-purple',
                                $site->isOutOfAddis() => 'badge-red',
                                default => 'badge-blue',
                            };
                        @endphp
                        <th class="text-right" style="position:sticky;top:0;z-index:20;background:var(--bg-card);min-width:95px;">
                            <a href="{{ route('sites.show', $site) }}" class="badge {{ $badgeClass }}" style="font-size:10.5px;text-decoration:none;cursor:pointer;" title="{{ $site->name }} ({{ $site->type_label }})">
                                {{ $site->code }}
                            </a>
                        </th>
                    @endforeach
                    <th class="text-right" style="position:sticky;right:0;top:0;z-index:30;background:var(--bg-card);min-width:95px;color:var(--text-primary);font-weight:700;box-shadow:-4px 0 8px -2px rgba(0,0,0,0.12);">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $mat)
                <tr>
                    <td class="font-mono" style="position:sticky;left:0;z-index:10;background:var(--bg-card);width:115px;min-width:115px;max-width:115px;color:var(--text-muted);font-size:11px;">{{ $mat->item_code }}</td>
                    <td style="position:sticky;left:115px;z-index:10;background:var(--bg-card);width:240px;min-width:240px;max-width:240px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;box-shadow:4px 0 8px -2px rgba(0,0,0,0.12);" title="{{ $mat->name }}">{{ $mat->name }}</td>
                    <td><span class="badge badge-gray" style="font-size:10px;">{{ $mat->unit_of_measure }}</span></td>
                    @foreach($sites as $site)
                        @php $bal = $matrix[$mat->id][$site->id] ?? 0.0; @endphp
                        <td class="text-right font-mono {{ $bal < 0 ? 'text-red' : ($bal === 0.0 ? 'text-muted' : '') }}">
                            {{ $bal != 0 ? number_format($bal, 0) : '—' }}
                        </td>
                    @endforeach
                    <td class="text-right font-mono font-bold {{ ($totals[$mat->id] ?? 0) > 0 ? 'text-green' : 'text-muted' }}" style="position:sticky;right:0;z-index:10;background:var(--bg-card);box-shadow:-4px 0 8px -2px rgba(0,0,0,0.12);">
                        {{ number_format($totals[$mat->id] ?? 0, 0) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $sites->count() + 4 }}" class="empty-state">No materials found matching your filters.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
