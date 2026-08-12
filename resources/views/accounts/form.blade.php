@extends('layouts.app')
@php($editing = isset($account))
@section('title', $editing ? 'Edit Account' : 'Add Account')
@section('content')
@include('partials.page-heading', ['title' => $editing ? 'Edit Account' : 'Add Account', 'subtitle' => 'Accounts drive income mapping and expense report columns.'])
<form method="POST" action="{{ $editing ? route('accounts.update', $account) : route('accounts.store') }}" class="sf-card">@csrf @if($editing) @method('PUT') @endif
<div class="sf-card-body"><div class="row g-3">
<div class="col-md-4"><label class="form-label required">Account Code</label><input class="form-control" name="code" required maxlength="40" value="{{ old('code', $account->code ?? '') }}"></div>
<div class="col-md-8"><label class="form-label required">Account Name</label><input class="form-control" name="name" required maxlength="150" value="{{ old('name', $account->name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label required">Type</label><select class="form-select" name="type" required><option value="income" @selected(old('type', $account->type ?? '') === 'income')>Income</option><option value="expense" @selected(old('type', $account->type ?? '') === 'expense')>Expense</option></select></div>
<div class="col-md-6"><label class="form-label">Entity</label><select class="form-select" name="entity_id"><option value="">Shared / All entities</option>@foreach($entities as $entity)<option value="{{ $entity->id }}" @selected(old('entity_id', $account->entity_id ?? '') == $entity->id)>{{ $entity->name }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active ?? true))><span class="form-check-label">Active account</span></label></div>
</div></div><div class="sf-card-header justify-content-end"><a class="btn btn-light" href="{{ route('accounts.index') }}">Cancel</a><button class="btn btn-primary">Save Account</button></div></form>
@endsection
