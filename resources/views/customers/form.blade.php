@extends('layouts.app')
@php($editing = isset($customer))
@section('title', $editing ? 'Edit Customer' : 'Add Customer')
@section('content')
@include('partials.page-heading', ['title' => $editing ? 'Edit Customer' : 'Add Customer', 'subtitle' => 'Save contact and billing details with entity ownership tags.'])
<form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}" class="sf-card">@csrf @if($editing) @method('PUT') @endif
    <div class="sf-card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label required">Name</label><input class="form-control @error('name') is-invalid @enderror" name="name" maxlength="150" required value="{{ old('name', $customer->name ?? '') }}"></div>
        <div class="col-md-6"><label class="form-label">Phone Number</label><input class="form-control @error('phone') is-invalid @enderror" name="phone" maxlength="30" value="{{ old('phone', $customer->phone ?? '') }}"></div>
        <div class="col-md-6"><label class="form-label">Email Address</label><input class="form-control @error('email') is-invalid @enderror" type="email" name="email" maxlength="255" value="{{ old('email', $customer->email ?? '') }}"></div>
        <div class="col-md-6"><label class="form-label required">Entity Tags</label><div class="border rounded p-2 d-flex flex-wrap gap-3">@foreach($entities as $entity)<label class="form-check"><input class="form-check-input" type="checkbox" name="entity_ids[]" value="{{ $entity->id }}" @checked(in_array($entity->id, old('entity_ids', isset($customer) ? $customer->entities->pluck('id')->all() : [])))><span class="form-check-label">{{ $entity->name }}</span></label>@endforeach</div></div>
        <div class="col-12"><label class="form-label">Billing Address</label><textarea class="form-control" name="billing_address" rows="3" maxlength="1000">{{ old('billing_address', $customer->billing_address ?? '') }}</textarea></div>
        <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $customer->is_active ?? true))><span class="form-check-label">Active customer</span></label></div>
    </div></div>
    <div class="sf-card-header justify-content-end"><a href="{{ route('customers.index') }}" class="btn btn-light">Cancel</a><button class="btn btn-primary">Save Customer</button></div>
</form>
@endsection
