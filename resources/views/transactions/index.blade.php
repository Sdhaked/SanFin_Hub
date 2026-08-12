@extends('layouts.app')
@php($isIncome = $type === 'income')
@section('title', $isIncome ? 'Income / Sales' : 'Expenses')
@section('content')
@include('partials.page-heading', ['title' => $isIncome ? 'Income / Sales' : 'Expenses', 'subtitle' => $isIncome ? 'Customer sales, payment proofs and invoices.' : 'Entity-owned costs with mandatory bill proof.', 'actions' => new Illuminate\Support\HtmlString('<a href="'.($isIncome ? route('income.create') : route('expenses.create')).'" class="btn btn-primary">'.($isIncome ? 'Record Income' : 'Record Expense').'</a>')])
<div class="sf-card mb-3"><div class="sf-card-body"><form method="GET" class="sf-filter">
<div><label class="form-label">Entity</label><select name="entity_id" class="form-select form-select-sm"><option value="">All entities</option>@foreach($entities as $entity)<option value="{{ $entity->id }}" @selected(request('entity_id') == $entity->id)>{{ $entity->name }}</option>@endforeach</select></div>
<div><label class="form-label">From</label><input type="date" class="form-control form-control-sm" name="from" value="{{ request('from') }}"></div>
<div><label class="form-label">To</label><input type="date" class="form-control form-control-sm" name="to" value="{{ request('to') }}"></div>
<div><label class="form-label">Search</label><input class="form-control form-control-sm" name="search" value="{{ request('search') }}" placeholder="Number or description"></div>
<div><button class="btn btn-sm btn-outline-primary w-100">Apply Filters</button></div>
</form></div></div>
<div class="sf-card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Date / No.</th><th>Entity</th><th>{{ $isIncome ? 'Customer' : 'Expense Account' }}</th><th>Description</th><th>Proof</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($transactions as $transaction)<tr><td>{{ $transaction->transaction_date->format('d M Y') }}<br><small class="text-muted">{{ $transaction->transaction_number }}</small></td><td><span class="sf-chip">{{ $transaction->entity->name }}</span></td><td>{{ $isIncome ? ($transaction->customer?->name ?? 'Walk-in / Direct') : $transaction->account->name }}</td><td>{{ Illuminate\Support\Str::limit($transaction->description, 60) ?: '—' }}</td><td>@if($transaction->attachments->isNotEmpty())<span class="badge bg-success">Uploaded</span>@else<span class="badge bg-secondary">None</span>@endif</td><td class="text-end fw-bold sf-money">€{{ number_format($transaction->total_amount, 2) }}</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ $isIncome ? route('income.show', $transaction) : route('expenses.show', $transaction) }}">View</a> <a class="btn btn-sm btn-outline-secondary" href="{{ $isIncome ? route('income.edit', $transaction) : route('expenses.edit', $transaction) }}">Edit</a></td></tr>
@empty<tr><td colspan="7" class="sf-empty">No {{ $isIncome ? 'income' : 'expense' }} records found.</td></tr>@endforelse
</tbody></table></div>@if($transactions->hasPages())<div class="sf-card-body">{{ $transactions->withQueryString()->links() }}</div>@endif</div>
@endsection
