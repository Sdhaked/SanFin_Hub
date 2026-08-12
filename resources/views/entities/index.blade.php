@extends('layouts.app')
@section('title', 'Entity Settings')
@section('content')
@include('partials.page-heading', [
    'title' => 'Personal & Company Settings',
    'subtitle' => 'Manage the contact details, invoice identity, and logo used for each entity.',
    'actions' => new Illuminate\Support\HtmlString('<a href="'.route('entities.create').'" class="btn btn-primary">Add Company</a>'),
])

<div class="row g-3">
    @forelse($entities as $entity)
        <div class="col-12 col-md-6 col-xl-3">
            <article class="sf-card h-100">
                <div class="sf-card-body d-flex flex-column h-100">
                    <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                        @if($entity->logo_path)
                            <img class="sf-entity-logo" src="{{ asset('storage/'.ltrim($entity->logo_path, '/')) }}" alt="{{ $entity->name }} logo">
                        @else
                            <div class="sf-entity-logo sf-entity-logo-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($entity->name, 0, 2)) }}</div>
                        @endif
                        <span class="badge {{ $entity->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $entity->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <h2 class="h5 mb-1">{{ $entity->name }}</h2>
                    <p class="text-muted small mb-3">{{ ucfirst($entity->type) }} entity</p>
                    <dl class="small mb-4">
                        <div class="d-flex justify-content-between gap-3"><dt class="text-muted fw-normal">Invoice prefix</dt><dd class="fw-semibold mb-2">{{ $entity->invoice_prefix }}</dd></div>
                        <div class="d-flex justify-content-between gap-3"><dt class="text-muted fw-normal">Accounts</dt><dd class="fw-semibold mb-2">{{ $entity->accounts_count }}</dd></div>
                        <div class="d-flex justify-content-between gap-3"><dt class="text-muted fw-normal">Transactions</dt><dd class="fw-semibold mb-0">{{ $entity->transactions_count }}</dd></div>
                    </dl>
                    <a class="btn btn-outline-primary mt-auto" href="{{ route('entities.edit', $entity) }}">Edit Settings</a>
                </div>
            </article>
        </div>
    @empty
        <div class="col-12">
            <div class="sf-card">
                <div class="sf-empty">
                    <p class="mb-3">No personal or company entities are assigned to your account.</p>
                    <a class="btn btn-primary" href="{{ route('entities.create') }}">Add Your First Company</a>
                </div>
            </div>
        </div>
    @endforelse
</div>
@endsection
