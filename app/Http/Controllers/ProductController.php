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
        $products = Product::query()->with('incomeAccount')
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('category', 'like', $term)->orWhere('sku', 'like', $term));
            })->orderBy('name')->paginate(20);

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', ['incomeAccounts' => $this->incomeAccounts()]);
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Product saved successfully.');
    }

    public function edit(Product $product)
    {
        $this->authorizeEntityId($product->entity_id);

        return view('products.form', ['product' => $product, 'incomeAccounts' => $this->incomeAccounts()]);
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

    private function incomeAccounts()
    {
        return Account::query()->whereIn('entity_id', $this->assignedEntityIds())->where('type', 'income')->where('is_active', true)
            ->whereHas('entity', fn ($q) => $q->where('slug', 'san-cakes'))->orderBy('name')->get();
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $cakes = Entity::query()->where('slug', 'san-cakes')->firstOrFail();
        $this->authorizeEntityId($cakes->id);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('products', 'name')
                    ->where(fn ($query) => $query->where('entity_id', $cakes->id))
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
        if ($account->type !== 'income' || (int) $account->entity_id !== (int) $cakes->id) {
            throw ValidationException::withMessages(['income_account_id' => 'Select a San Cakes income account.']);
        }
        $data['entity_id'] = $cakes->id;
        $data['is_active'] = $request->boolean('is_active');
        $data['track_inventory'] = $request->boolean('track_inventory');

        return $data;
    }
}
