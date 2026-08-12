<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Entity;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::query()->with(['entity', 'account', 'attachments'])
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->where('type', 'expense')->when($request->integer('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->input('to')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where(fn ($inner) => $inner->where('transaction_number', 'like', $term)->orWhere('description', 'like', $term));
            })->latest('transaction_date')->latest('id')->paginate(20);

        return view('transactions.index', ['type' => 'expense', 'transactions' => $transactions, 'entities' => $this->entities()]);
    }

    public function create()
    {
        return view('transactions.expense-form', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request, true);
        $transaction = DB::transaction(fn () => $this->persist($request, $validated));

        return redirect()->route('expenses.show', $transaction)->with('success', 'Expense and proof saved successfully.');
    }

    public function show(Transaction $expense)
    {
        abort_unless($expense->type === 'expense', 404);
        $this->authorizeEntityId($expense->entity_id);

        return view('transactions.show', ['transaction' => $expense->load(['entity', 'account', 'items', 'attachments'])]);
    }

    public function edit(Transaction $expense)
    {
        abort_unless($expense->type === 'expense', 404);
        $this->authorizeEntityId($expense->entity_id);

        return view('transactions.expense-form', $this->formData() + ['transaction' => $expense->load('attachments')]);
    }

    public function update(Request $request, Transaction $expense)
    {
        abort_unless($expense->type === 'expense', 404);
        $this->authorizeEntityId($expense->entity_id);
        $requiresProof = ! $expense->attachments()->where('kind', 'expense_proof')->exists();
        $validated = $this->validated($request, $requiresProof);
        DB::transaction(fn () => $this->persist($request, $validated, $expense));

        return redirect()->route('expenses.show', $expense)->with('success', 'Expense updated successfully.');
    }

    private function persist(Request $request, array $data, ?Transaction $transaction = null): Transaction
    {
        $this->authorizeEntityId($data['entity_id']);
        $account = Account::findOrFail($data['account_id']);
        if ($account->type !== 'expense' || ($account->entity_id && (int) $account->entity_id !== (int) $data['entity_id'])) {
            throw ValidationException::withMessages(['account_id' => 'Select an expense account available to this entity.']);
        }
        $values = [
            'entity_id' => $data['entity_id'], 'customer_id' => null, 'account_id' => $account->id,
            'created_by' => auth()->id(), 'type' => 'expense', 'transaction_date' => $data['transaction_date'],
            'description' => $data['description'], 'subtotal' => $data['total_amount'], 'tax_amount' => 0,
            'total_amount' => $data['total_amount'], 'payment_method' => $data['payment_method'] ?? null,
            'status' => 'completed', 'currency' => 'EUR',
        ];
        if ($transaction) {
            $transaction->update($values);
        } else {
            $transaction = Transaction::create($values);
            $transaction->update(['transaction_number' => 'EXP-'.$transaction->transaction_date->format('Y').'-'.str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT)]);
        }
        $transaction->items()->delete();
        $transaction->items()->create(['item_type' => null, 'item_id' => null, 'item_name' => $account->name, 'description' => $data['description'], 'quantity' => 1, 'unit_price' => $data['total_amount'], 'tax_amount' => 0, 'line_total' => $data['total_amount']]);

        if ($request->hasFile('proof')) {
            foreach ($transaction->attachments()->where('kind', 'expense_proof')->get() as $old) {
                Storage::disk($old->disk)->delete($old->path);
                $old->delete();
            }
            $file = $request->file('proof');
            $path = $file->store('expense-proofs/'.$transaction->transaction_date->format('Y/m'), 'local');
            $transaction->attachments()->create(['uploaded_by' => auth()->id(), 'disk' => 'local', 'path' => $path, 'kind' => 'expense_proof', 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
        }

        return $transaction->fresh();
    }

    private function validated(Request $request, bool $proofRequired): array
    {
        return $request->validate([
            'transaction_date' => ['required', 'date'], 'entity_id' => ['required', Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds())],
            'account_id' => ['required', 'exists:accounts,id'], 'total_amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'payment_method' => ['nullable', 'in:bank_transfer,cash,card,direct_debit,other'], 'description' => ['required', 'string', 'max:1000'],
            'proof' => [$proofRequired ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
    }

    private function entities()
    {
        return Entity::query()->whereIn('id', $this->assignedEntityIds())->where('is_active', true)->orderBy('id')->get();
    }

    private function formData(): array
    {
        return [
            'entities' => $this->entities(),
            'expenseAccounts' => Account::query()
                ->where('type', 'expense')
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('entity_id')->orWhereIn('entity_id', $this->assignedEntityIds()))
                ->orderBy('name')
                ->get(),
        ];
    }
}
