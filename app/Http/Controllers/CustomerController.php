<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Entity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()->with('entities')
            ->whereHas('entities', fn ($query) => $query->whereIn('entities.id', $this->assignedEntityIds()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })->latest()->paginate(20);

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.form', ['entities' => $this->entities()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $customer = Customer::create($data);
        $customer->entities()->sync($request->input('entity_ids', []));

        return redirect()->route('customers.index')->with('success', 'Customer saved successfully.');
    }

    public function edit(Customer $customer)
    {
        $this->authorizeCustomer($customer);
        $customer->load('entities');

        return view('customers.form', ['customer' => $customer, 'entities' => $this->entities()]);
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($customer);
        $customer->update($this->validated($request, $customer));
        $outsideAssignments = $customer->entities()
            ->whereNotIn('entities.id', $this->assignedEntityIds())
            ->pluck('entities.id')
            ->all();
        $customer->entities()->sync(array_values(array_unique([
            ...$outsideAssignments,
            ...array_map('intval', $request->input('entity_ids', [])),
        ])));

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        $outsideAssignments = $customer->entities()
            ->whereNotIn('entities.id', $this->assignedEntityIds())
            ->exists();
        if ($outsideAssignments) {
            $customer->entities()->detach($this->assignedEntityIds());

            return back()->with('success', 'Customer removed from your assigned entities.');
        }

        $customer->delete();

        return back()->with('success', 'Customer removed.');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('customers', 'email')->ignore($customer)],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'entity_ids' => ['required', 'array', 'min:1'],
            'entity_ids.*' => [
                'integer',
                Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds()),
            ],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['entity_ids']);

        return $data;
    }

    private function entities()
    {
        return Entity::query()
            ->whereIn('id', $this->assignedEntityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function authorizeCustomer(Customer $customer): void
    {
        abort_unless(
            $customer->entities()->whereIn('entities.id', $this->assignedEntityIds())->exists(),
            403,
        );
    }
}
