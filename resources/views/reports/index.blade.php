@extends('layouts.app')
@section('title', 'Reports & Exports')
@section('content')
@include('partials.page-heading', ['title' => 'Reports & Exports', 'subtitle' => 'Entity-filtered performance, accountant workbooks and print-ready PDFs.'])

<div class="sf-card mb-3"><div class="sf-card-body">
    <form method="GET" action="{{ route('reports.index') }}" class="sf-filter">
        <div><label class="form-label" for="report-entity">Entity</label><select class="form-select" id="report-entity" name="entity_id"><option value="">All entities</option>@foreach($entities as $entity)<option value="{{ $entity->id }}" @selected($filters['entity_id'] === $entity->id)>{{ $entity->name }}</option>@endforeach</select></div>
        <div><label class="form-label" for="report-from">From</label><input class="form-control" id="report-from" type="date" name="from" value="{{ $filters['from'] }}" required></div>
        <div><label class="form-label" for="report-to">To</label><input class="form-control" id="report-to" type="date" name="to" value="{{ $filters['to'] }}" required></div>
        <div><button class="btn btn-primary w-100">Apply filters</button></div>
        <div><a class="btn btn-outline-secondary w-100" href="{{ route('reports.index') }}">Reset</a></div>
    </form>
</div></div>

@php($symbol = match($summary['currency']) {'EUR' => '€', 'GBP' => '£', 'USD' => '$', 'INR' => '₹', default => $summary['currency'].' '})
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="sf-card sf-stat text-success"><div class="sf-stat-label">Income</div><div class="sf-stat-value">{{ $symbol }}{{ number_format($summary['totals']['income'], 2) }}</div><div class="sf-stat-note">Selected period</div></div></div>
    <div class="col-6 col-xl-3"><div class="sf-card sf-stat text-danger"><div class="sf-stat-label">Expenses</div><div class="sf-stat-value">{{ $symbol }}{{ number_format($summary['totals']['expense'], 2) }}</div><div class="sf-stat-note">Cancelled records excluded</div></div></div>
    <div class="col-6 col-xl-3"><div class="sf-card sf-stat text-primary"><div class="sf-stat-label">Net</div><div class="sf-stat-value">{{ $symbol }}{{ number_format($summary['totals']['net'], 2) }}</div><div class="sf-stat-note">Income minus expenses</div></div></div>
    <div class="col-6 col-xl-3"><div class="sf-card sf-stat text-warning"><div class="sf-stat-label">Transactions</div><div class="sf-stat-value">{{ number_format($summary['totals']['transaction_count']) }}</div><div class="sf-stat-note">Verified records in scope</div></div></div>
</div>

@php($query = ['from' => $filters['from'], 'to' => $filters['to']] + ($filters['entity_id'] ? ['entity_id' => $filters['entity_id']] : []))
<div class="sf-card mb-3"><div class="sf-card-header"><strong>Download reports</strong><span class="small text-muted">Excel files preserve formulas; PDFs are print-ready.</span></div><div class="sf-card-body">
    <div class="row g-3">
        <div class="col-md-6 col-xl-3"><div class="border rounded-3 p-3 h-100"><h2 class="h6">Master consolidated Excel</h2><p class="small text-muted">Personal and every company income column side-by-side with dynamic expense heads.</p><a class="btn btn-sm btn-success" href="{{ route('reports.consolidated.excel', ['from' => $filters['from'], 'to' => $filters['to']]) }}">Download .xlsx</a></div></div>
        <div class="col-md-6 col-xl-3"><div class="border rounded-3 p-3 h-100"><h2 class="h6">Detailed income Excel</h2><p class="small text-muted">Customer, items, account, payment and totals for the current filter.</p><a class="btn btn-sm btn-success" href="{{ route('reports.income.excel', $query) }}">Download .xlsx</a></div></div>
        <div class="col-md-6 col-xl-3"><div class="border rounded-3 p-3 h-100"><h2 class="h6">Detailed expenditure Excel</h2><p class="small text-muted">Expense accounts, descriptions, references and totals.</p><a class="btn btn-sm btn-success" href="{{ route('reports.expense.excel', $query) }}">Download .xlsx</a></div></div>
        <div class="col-md-6 col-xl-3"><div class="border rounded-3 p-3 h-100"><h2 class="h6">Summary PDF</h2><p class="small text-muted">Entity performance, monthly trend and expense breakdown.</p><a class="btn btn-sm btn-outline-danger" href="{{ route('reports.pdf', $query) }}">Download PDF</a></div></div>
    </div>
</div></div>

<div class="row g-3 mb-3">
    <div class="col-xl-7"><div class="sf-card h-100"><div class="sf-card-header"><strong>Monthly performance</strong></div><div class="table-responsive"><table class="table"><thead><tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expense</th><th class="text-end">Net</th></tr></thead><tbody>@foreach($summary['monthly'] as $row)<tr><td>{{ $row['label'] }}</td><td class="text-end text-success sf-money">{{ $symbol }}{{ number_format($row['income'], 2) }}</td><td class="text-end text-danger sf-money">{{ $symbol }}{{ number_format($row['expense'], 2) }}</td><td class="text-end fw-bold sf-money">{{ $symbol }}{{ number_format($row['net'], 2) }}</td></tr>@endforeach</tbody></table></div></div></div>
    <div class="col-xl-5"><div class="sf-card h-100"><div class="sf-card-header"><strong>Entity performance</strong></div><div class="table-responsive"><table class="table"><thead><tr><th>Entity</th><th class="text-end">Income</th><th class="text-end">Expense</th><th class="text-end">Net</th></tr></thead><tbody>@forelse($summary['by_entity'] as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $symbol }}{{ number_format($row['income'], 2) }}</td><td class="text-end">{{ $symbol }}{{ number_format($row['expense'], 2) }}</td><td class="text-end fw-bold">{{ $symbol }}{{ number_format($row['net'], 2) }}</td></tr>@empty<tr><td colspan="4" class="sf-empty">No entities found.</td></tr>@endforelse</tbody></table></div></div></div>
</div>

<div class="sf-card mb-3"><div class="sf-card-header"><strong>Expense heads</strong></div><div class="table-responsive"><table class="table"><thead><tr><th>Expense account</th><th>Entity</th><th>Category</th><th class="text-end">Records</th><th class="text-end">Amount</th></tr></thead><tbody>@forelse($summary['expense_heads'] as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['entity_name'] }}</td><td>{{ $row['category'] ?: '—' }}</td><td class="text-end">{{ $row['transaction_count'] }}</td><td class="text-end fw-bold sf-money">{{ $symbol }}{{ number_format($row['amount'], 2) }}</td></tr>@empty<tr><td colspan="5" class="sf-empty">No expenses in this period.</td></tr>@endforelse</tbody></table></div></div>

<div class="sf-card"><div class="sf-card-header"><strong>Recent exports</strong><span class="small text-muted">Your latest generated files</span></div><div class="table-responsive"><table class="table"><thead><tr><th>Generated</th><th>Report</th><th>Period</th><th>Format</th><th class="text-end">Records</th><th>Status</th></tr></thead><tbody>@forelse($recentExports as $export)<tr><td>{{ $export->created_at->format('d M Y, H:i') }}</td><td>{{ str($export->report_type)->replace('_', ' ')->title() }}</td><td>{{ $export->period_start?->format('d M Y') }} – {{ $export->period_end?->format('d M Y') }}</td><td>{{ strtoupper($export->format) }}</td><td class="text-end">{{ number_format($export->record_count) }}</td><td><span class="badge {{ $export->status === 'completed' ? 'bg-success' : ($export->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($export->status) }}</span></td></tr>@empty<tr><td colspan="6" class="sf-empty">No reports have been exported yet.</td></tr>@endforelse</tbody></table></div></div>
@endsection
