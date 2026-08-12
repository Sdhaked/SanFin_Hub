@extends('layouts.app')
@php($editing = isset($service))
@section('title', $editing ? 'Edit Service' : 'Add Service')
@section('content')
@include('partials.page-heading', ['title' => $editing ? 'Edit Service' : 'Add Service', 'subtitle' => 'The income account is mapped to the selected business.'])
<form method="POST" action="{{ $editing ? route('services.update', $service) : route('services.store') }}" class="sf-card">@csrf @if($editing) @method('PUT') @endif
<div class="sf-card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Service Name</label><input class="form-control" name="name" required maxlength="150" value="{{ old('name', $service->name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label required">Business Entity</label><select class="form-select" name="entity_id" required data-entity-select><option value="">Select business</option>@foreach($entities as $entity)<option value="{{ $entity->id }}" @selected(old('entity_id', $service->entity_id ?? '') == $entity->id)>{{ $entity->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label required">Default Rate (€)</label><input class="form-control" type="number" min="0" step="0.01" name="default_rate" required value="{{ old('default_rate', $service->default_rate ?? '') }}"></div>
<div class="col-md-6"><label class="form-label required">Income Account</label><select class="form-select" name="income_account_id" required data-entity-dependent><option value="">Select account</option>@foreach($incomeAccounts as $account)<option value="{{ $account->id }}" data-entity="{{ $account->entity_id }}" @selected(old('income_account_id', $service->income_account_id ?? '') == $account->id)>{{ $account->entity->name }} — {{ $account->name }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4">{{ old('description', $service->description ?? '') }}</textarea></div>
<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true))><span class="form-check-label">Active service</span></label></div>
</div></div><div class="sf-card-header justify-content-end"><a class="btn btn-light" href="{{ route('services.index') }}">Cancel</a><button class="btn btn-primary">Save Service</button></div></form>
@endsection
