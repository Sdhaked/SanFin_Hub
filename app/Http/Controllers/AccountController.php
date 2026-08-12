<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Entity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index()
    {
        return view('accounts.index', ['accounts' => Account::query()
            ->with('entity')
            ->where(function ($query): void {
                $query->whereIn('entity_id', $this->assignedEntityIds())
                    ->orWhere(fn ($shared) => $shared->whereNull('entity_id')->where('type', 'expense'));
            })
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(30)]);
    }

    public function create()
    {
        return view('accounts.form', ['entities' => $this->entities()]);
    }

    public function store(Request $request)
    {
        Account::create($this->validated($request));

        return redirect()->route('accounts.index')->with('success', 'Account saved successfully.');
    }

    public function edit(Account $account)
    {
        $this->authorizeAccount($account);

        return view('accounts.form', ['account' => $account, 'entities' => $this->entities()]);
    }

    public function update(Request $request, Account $account)
    {
        $this->authorizeAccount($account);
        $account->update($this->validated($request, $account));

        return redirect()->route('accounts.index')->with('success', 'Account updated successfully.');
    }

    public function destroy(Account $account)
    {
        $this->authorizeAccount($account);
        if ($account->transactions()->exists() || $account->services()->exists() || $account->products()->exists()) {
            return back()->with('error', 'This account is already in use and cannot be deleted. Deactivate it instead.');
        }
        $account->delete();

        return back()->with('success', 'Account removed.');
    }

    private function validated(Request $request, ?Account $account = null): array
    {
        $entityId = $request->input('entity_id') ?: null;

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('accounts', 'code')
                    ->where(fn ($query) => $entityId === null
                        ? $query->whereNull('entity_id')
                        : $query->where('entity_id', $entityId))
                    ->ignore($account),
            ],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'entity_id' => [
                'nullable',
                Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds()),
            ],
        ]);
        if ($data['type'] === 'income' && $entityId === null) {
            throw ValidationException::withMessages([
                'entity_id' => 'Income accounts must belong to one of your assigned entities.',
            ]);
        }
        $data['category'] = $data['type'];
        $data['is_active'] = $request->boolean('is_active');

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

    private function authorizeAccount(Account $account): void
    {
        $isSharedExpense = $account->entity_id === null && $account->type === 'expense';

        abort_unless(
            $isSharedExpense || in_array((int) $account->entity_id, $this->assignedEntityIds(), true),
            403,
        );
    }
}
