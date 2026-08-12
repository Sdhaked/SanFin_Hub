@extends('layouts.app')
@section('title', 'Accounts')
@section('content')
@include('partials.page-heading', ['title' => 'Income & Expense Accounts', 'subtitle' => 'Simple chart of accounts used for mapping and reports.', 'actions' => new Illuminate\Support\HtmlString('<a href="'.route('accounts.create').'" class="btn btn-primary">Add Account</a>')])
<div class="sf-card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Entity</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($accounts as $account)<tr><td>{{ $account->code }}</td><td><strong>{{ $account->name }}</strong></td><td><span class="badge {{ $account->type === 'income' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($account->type) }}</span></td><td>{{ $account->entity?->name ?? 'Shared / All' }}</td><td>{{ $account->is_active ? 'Active' : 'Inactive' }}</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.edit', $account) }}">Edit</a> <form class="d-inline" method="POST" action="{{ route('accounts.destroy', $account) }}" data-confirm="Delete this account?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
@empty<tr><td colspan="6" class="sf-empty">No accounts configured.</td></tr>@endforelse
</tbody></table></div>@if($accounts->hasPages())<div class="sf-card-body">{{ $accounts->links() }}</div>@endif</div>
@endsection
