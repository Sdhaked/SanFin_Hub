@extends('layouts.app')
@section('title', 'Customers')
@section('content')
@include('partials.page-heading', ['title' => 'Customers', 'subtitle' => 'Customers can belong to one or more entities.', 'actions' => new Illuminate\Support\HtmlString('<a href="'.route('customers.create').'" class="btn btn-primary">Add Customer</a>')])
<div class="sf-card">
    <div class="sf-card-header">
        <strong>Customer Directory</strong>
        <form method="GET" class="d-flex gap-2"><input class="form-control form-control-sm" name="search" value="{{ request('search') }}" placeholder="Name, email or phone"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Name</th><th>Contact</th><th>Entity Tags</th><th>Billing Address</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td><strong>{{ $customer->name }}</strong></td>
                    <td>{{ $customer->phone ?: '—' }}<br><small class="text-muted">{{ $customer->email ?: 'No email' }}</small></td>
                    <td>@foreach($customer->entities as $entity)<span class="sf-chip">{{ $entity->name }}</span>@endforeach</td>
                    <td>{{ Illuminate\Support\Str::limit($customer->billing_address, 55) ?: '—' }}</td>
                    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('customers.edit', $customer) }}">Edit</a> <form class="d-inline" method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Delete this customer?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td>
                </tr>
            @empty<tr><td colspan="5" class="sf-empty">No customers found.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())<div class="sf-card-body">{{ $customers->withQueryString()->links() }}</div>@endif
</div>
@endsection
