<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Entity;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index()
    {
        return view('services.index', ['services' => Service::query()
            ->with(['entity', 'incomeAccount'])
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->orderBy('name')
            ->paginate(20)]);
    }

    public function create()
    {
        return view('services.form', $this->formData());
    }

    public function store(Request $request)
    {
        Service::create($this->validated($request));

        return redirect()->route('services.index')->with('success', 'Service saved successfully.');
    }

    public function edit(Service $service)
    {
        $this->authorizeEntityId($service->entity_id);

        return view('services.form', $this->formData() + compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $this->authorizeEntityId($service->entity_id);
        $service->update($this->validated($request, $service));

        return redirect()->route('services.index')->with('success', 'Service updated successfully.');
    }

    public function destroy(Service $service)
    {
        $this->authorizeEntityId($service->entity_id);
        $service->delete();

        return back()->with('success', 'Service removed.');
    }

    private function formData(): array
    {
        return [
            'entities' => Entity::query()->whereIn('id', $this->assignedEntityIds())->whereIn('slug', ['san-drives', 'san-trains'])->where('is_active', true)->get(),
            'incomeAccounts' => Account::query()->with('entity')->whereIn('entity_id', $this->assignedEntityIds())->where('type', 'income')->where('is_active', true)->whereHas('entity', fn ($q) => $q->whereIn('slug', ['san-drives', 'san-trains']))->get(),
        ];
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $entityId = $request->input('entity_id');

        $data = $request->validate([
            'entity_id' => ['required', Rule::exists('entities', 'id')->where(fn ($q) => $q->whereIn('id', $this->assignedEntityIds())->whereIn('slug', ['san-drives', 'san-trains']))],
            'income_account_id' => ['required', 'exists:accounts,id'],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('services', 'name')
                    ->where(fn ($query) => $query->where('entity_id', $entityId))
                    ->ignore($service),
            ],
            'default_rate' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $account = Account::findOrFail($data['income_account_id']);
        if ($account->type !== 'income' || (int) $account->entity_id !== (int) $data['entity_id']) {
            throw ValidationException::withMessages(['income_account_id' => 'Select an income account belonging to the selected business.']);
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
