<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Entity;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()->with(['entity', 'incomeAccount'])
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('category', 'like', $term)->orWhere('sku', 'like', $term));
            })->orderBy('name')->paginate(20);

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', $this->formData());
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Product saved successfully.');
    }

    public function edit(Product $product)
    {
        $this->authorizeEntityId($product->entity_id);

        return view('products.form', $this->formData($product) + compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeEntityId($product->entity_id);
        $product->update($this->validated($request, $product));

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $this->authorizeEntityId($product->entity_id);
        $product->delete();

        return back()->with('success', 'Product removed.');
    }

    private function formData(?Product $product = null): array
    {
        return [
            'entities' => Entity::query()->whereIn('id', $this->assignedEntityIds())->where('type', 'business')
                ->where(fn ($query) => $query->where('is_active', true)->when($product, fn ($current) => $current->orWhere('entities.id', $product->entity_id)))
                ->orderBy('name')->get(),
            'incomeAccounts' => Account::query()->with('entity')->whereIn('entity_id', $this->assignedEntityIds())->where('type', 'income')
                ->where(fn ($query) => $query->where('is_active', true)->when($product, fn ($current) => $current->orWhere('accounts.id', $product->income_account_id)))
                ->whereHas('entity', fn ($query) => $query->where('type', 'business')
                    ->where(fn ($entityQuery) => $entityQuery->where('is_active', true)->when($product, fn ($current) => $current->orWhere('entities.id', $product->entity_id))))
                ->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $entityId = $request->input('entity_id');

        $data = $request->validate([
            'entity_id' => ['required', Rule::exists('entities', 'id')->where(function ($query) use ($product): void {
                $query->whereIn('id', $this->assignedEntityIds())
                    ->where('type', 'business')
                    ->where(fn ($entityQuery) => $entityQuery->where('is_active', true)->when($product, fn ($current) => $current->orWhere('id', $product->entity_id)));
            })],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('products', 'name')
                    ->where(fn ($query) => $query->where('entity_id', $entityId))
                    ->ignore($product),
            ],
            'category' => ['nullable', 'string', 'max:100'],
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product)],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'stock_quantity' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'income_account_id' => ['required', 'exists:accounts,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $account = Account::findOrFail($data['income_account_id']);
        $retainingCurrentAccount = $product && (int) $account->id === (int) $product->income_account_id;
        if ($account->type !== 'income'
            || (int) $account->entity_id !== (int) $data['entity_id']
            || (! $account->is_active && ! $retainingCurrentAccount)) {
            throw ValidationException::withMessages(['income_account_id' => 'Select an income account belonging to the selected business.']);
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['track_inventory'] = $request->boolean('track_inventory');

        return $data;
    }
}
