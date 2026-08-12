@extends('layouts.app')
@php($editing = isset($product))
@section('title', $editing ? 'Edit Product' : 'Add Product')
@section('content')
@include('partials.page-heading', ['title' => $editing ? 'Edit Product' : 'Add Product', 'subtitle' => 'Track products and stock for any active company.'])
<form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="sf-card">@csrf @if($editing) @method('PUT') @endif
<div class="sf-card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Product Name</label><input class="form-control" name="name" required maxlength="150" value="{{ old('name', $product->name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label required">Business Entity</label><select class="form-select" name="entity_id" required data-entity-select><option value="">Select business</option>@foreach($entities as $entity)<option value="{{ $entity->id }}" @selected(old('entity_id', $product->entity_id ?? '') == $entity->id)>{{ $entity->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Category</label><input class="form-control" name="category" maxlength="100" value="{{ old('category', $product->category ?? '') }}"></div>
<div class="col-md-3"><label class="form-label">SKU</label><input class="form-control" name="sku" maxlength="80" value="{{ old('sku', $product->sku ?? '') }}"></div>
<div class="col-md-4"><label class="form-label required">Unit Price (€)</label><input class="form-control" type="number" min="0" step="0.01" name="unit_price" required value="{{ old('unit_price', $product->unit_price ?? '') }}"></div>
<div class="col-md-4"><label class="form-label required">Stock Quantity</label><input class="form-control" type="number" min="0" step="0.01" name="stock_quantity" required value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}"></div>
<div class="col-md-4"><label class="form-label required">Low Stock Alert</label><input class="form-control" type="number" min="0" step="0.01" name="reorder_level" required value="{{ old('reorder_level', $product->reorder_level ?? 5) }}"></div>
<div class="col-md-6"><label class="form-label required">Income Account</label><select class="form-select" name="income_account_id" required data-entity-dependent><option value="">Select account</option>@foreach($incomeAccounts as $account)<option value="{{ $account->id }}" data-entity="{{ $account->entity_id }}" @selected(old('income_account_id', $product->income_account_id ?? '') == $account->id)>{{ $account->entity->name }} — {{ $account->name }}</option>@endforeach</select></div>
<div class="col-md-6 d-flex align-items-end gap-4"><label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))><span class="form-check-label">Active product</span></label><label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="track_inventory" value="1" @checked(old('track_inventory', $product->track_inventory ?? true))><span class="form-check-label">Track inventory</span></label></div>
<div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4">{{ old('description', $product->description ?? '') }}</textarea></div>
</div></div><div class="sf-card-header justify-content-end"><a class="btn btn-light" href="{{ route('products.index') }}">Cancel</a><button class="btn btn-primary">Save Product</button></div></form>
@endsection
