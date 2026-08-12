@extends('layouts.app')
@section('title', 'Services')
@section('content')
@include('partials.page-heading', ['title' => 'Services', 'subtitle' => 'Services are restricted to San Drives or San Trains.', 'actions' => new Illuminate\Support\HtmlString('<a href="'.route('services.create').'" class="btn btn-primary">Add Service</a>')])
<div class="sf-card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Service</th><th>Business</th><th>Default Rate</th><th>Income Account</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($services as $service)<tr><td><strong>{{ $service->name }}</strong><br><small class="text-muted">{{ Illuminate\Support\Str::limit($service->description, 60) }}</small></td><td><span class="sf-chip">{{ $service->entity->name }}</span></td><td class="sf-money">€{{ number_format($service->default_rate, 2) }}</td><td>{{ $service->incomeAccount->name }}</td><td>{{ $service->is_active ? 'Active' : 'Inactive' }}</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('services.edit', $service) }}">Edit</a> <form class="d-inline" method="POST" action="{{ route('services.destroy', $service) }}" data-confirm="Delete this service?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
@empty<tr><td colspan="6" class="sf-empty">No services configured.</td></tr>@endforelse
</tbody></table></div>@if($services->hasPages())<div class="sf-card-body">{{ $services->links() }}</div>@endif</div>
@endsection
