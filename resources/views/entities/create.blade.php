@extends('layouts.app')
@section('title', 'Add Company')
@section('content')
@include('partials.page-heading', [
    'title' => 'Add Company',
    'subtitle' => 'Create a business entity for separate accounts, transactions, invoices, and reports.',
])

<form method="POST" action="{{ route('entities.store') }}" enctype="multipart/form-data" class="sf-card">
    @csrf
    <div class="sf-card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label required" for="entity-name">Company Name</label>
                <input class="form-control @error('name') is-invalid @enderror" id="entity-name" name="name" required maxlength="150" autocomplete="organization" value="{{ old('name') }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('slug')<div class="d-block invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">A unique company identifier is generated automatically from this name.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="entity-type">Entity Type</label>
                <input class="form-control" id="entity-type" value="Business" disabled>
                <div class="form-text">New entries are created as business companies.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="entity-email">Business Email</label>
                <input class="form-control @error('email') is-invalid @enderror" id="entity-email" type="email" name="email" maxlength="255" autocomplete="email" value="{{ old('email') }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="entity-phone">Phone Number</label>
                <input class="form-control @error('phone') is-invalid @enderror" id="entity-phone" type="tel" name="phone" maxlength="30" autocomplete="tel" value="{{ old('phone') }}">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8">
                <label class="form-label" for="entity-address">Billing Address / Letterhead</label>
                <textarea class="form-control @error('billing_address') is-invalid @enderror" id="entity-address" name="billing_address" rows="4" maxlength="2000" autocomplete="street-address">{{ old('billing_address') }}</textarea>
                @error('billing_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label required" for="entity-prefix">Invoice Prefix</label>
                <input class="form-control text-uppercase @error('invoice_prefix') is-invalid @enderror" id="entity-prefix" name="invoice_prefix" required maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9_-]*" autocomplete="off" value="{{ old('invoice_prefix') }}">
                @error('invoice_prefix')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Must be unique. Example: ACME or ACME-2026.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="entity-logo">Company Logo</label>
                <input class="form-control @error('logo') is-invalid @enderror" id="entity-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG, or WebP. 32 to 3000 pixels per side, maximum 2 MB.</div>
            </div>
            <div class="col-12">
                <div class="rounded border bg-light p-3 small">
                    A default active <strong>Income</strong> account will be created and mapped to this company automatically.
                </div>
            </div>
            <div class="col-12">
                <label class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                    <span class="form-check-label">Company is active</span>
                </label>
                <div class="form-text">Active companies are immediately available in accounts, transactions, and filters.</div>
            </div>
        </div>
    </div>
    <div class="sf-card-header justify-content-end">
        <a class="btn btn-light" href="{{ route('entities.index') }}">Cancel</a>
        <button class="btn btn-primary" type="submit">Create Company</button>
    </div>
</form>
@endsection
