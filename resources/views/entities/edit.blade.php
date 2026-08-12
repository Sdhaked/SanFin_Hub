@extends('layouts.app')
@section('title', 'Edit '.$entity->name)
@section('content')
@include('partials.page-heading', [
    'title' => 'Edit '.$entity->name,
    'subtitle' => 'These details appear on invoices and customer emails for this entity.',
])

<form method="POST" action="{{ route('entities.update', $entity) }}" enctype="multipart/form-data" class="sf-card">
    @csrf
    @method('PUT')
    <div class="sf-card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label required" for="entity-name">Display Name</label>
                <input class="form-control" id="entity-name" name="name" required maxlength="150" value="{{ old('name', $entity->name) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="entity-type">Entity Type</label>
                <input class="form-control" id="entity-type" value="{{ ucfirst($entity->type) }}" disabled>
                <div class="form-text">The entity type is fixed.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="entity-email">Business Email</label>
                <input class="form-control" id="entity-email" type="email" name="email" maxlength="255" autocomplete="email" value="{{ old('email', $entity->email) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="entity-phone">Phone Number</label>
                <input class="form-control" id="entity-phone" type="tel" name="phone" maxlength="30" autocomplete="tel" value="{{ old('phone', $entity->phone) }}">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="entity-address">Billing Address / Letterhead</label>
                <textarea class="form-control" id="entity-address" name="billing_address" rows="4" maxlength="2000">{{ old('billing_address', $entity->billing_address) }}</textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label required" for="entity-prefix">Invoice Prefix</label>
                <input class="form-control text-uppercase" id="entity-prefix" name="invoice_prefix" required maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9_-]*" value="{{ old('invoice_prefix', $entity->invoice_prefix) }}">
                <div class="form-text">Example: SD or CAKES-2026.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="entity-logo">Company Logo</label>
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    @if($entity->logo_path)
                        <img class="sf-logo-preview" src="{{ asset('storage/'.ltrim($entity->logo_path, '/')) }}" alt="Current {{ $entity->name }} logo">
                    @else
                        <div class="sf-logo-preview sf-entity-logo-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($entity->name, 0, 2)) }}</div>
                    @endif
                    <div class="flex-grow-1">
                        <input class="form-control" id="entity-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, or WebP. 32 to 3000 pixels per side, maximum 2 MB.</div>
                        @if($entity->logo_path)
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))>
                                <span class="form-check-label">Remove the current logo</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12">
                <label class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $entity->is_active))>
                    <span class="form-check-label">Entity is active</span>
                </label>
                <div class="form-text">Inactive entities remain in historical reports but are hidden from new transaction forms.</div>
            </div>
        </div>
    </div>
    <div class="sf-card-header justify-content-end">
        <a class="btn btn-light" href="{{ route('entities.index') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">Save Settings</button>
    </div>
</form>
@endsection
