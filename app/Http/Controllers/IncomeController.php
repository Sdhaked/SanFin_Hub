<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IncomeController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::query()->with(['entity', 'customer', 'account', 'attachments'])
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->where('type', 'income')->when($request->integer('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->input('to')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where(fn ($inner) => $inner->where('transaction_number', 'like', $term)->orWhere('description', 'like', $term));
            })->latest('transaction_date')->latest('id')->paginate(20);

        return view('transactions.index', ['type' => 'income', 'transactions' => $transactions, 'entities' => $this->entities()]);
    }

    public function create()
    {
        return view('transactions.income-form', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $transaction = DB::transaction(fn () => $this->persist($request, $validated));

        return redirect()->route('income.show', $transaction)->with('success', 'Income saved and invoice created.');
    }

    public function show(Transaction $income)
    {
        abort_unless($income->type === 'income', 404);
        $this->authorizeEntityId($income->entity_id);

        return view('transactions.show', ['transaction' => $income->load(['entity', 'customer', 'account', 'items', 'attachments', 'invoice'])]);
    }

    public function edit(Transaction $income)
    {
        abort_unless($income->type === 'income', 404);
        $this->authorizeEntityId($income->entity_id);
        $income->load(['items', 'attachments']);
        $line = $income->items->first();
        $selectedItem = $line?->item_type && $line->item_type !== 'custom' ? $line->item_type.':'.$line->item_id : 'custom:0';

        return view('transactions.income-form', $this->formData() + ['transaction' => $income, 'line' => $line, 'selectedItem' => $selectedItem]);
    }

    public function update(Request $request, Transaction $income)
    {
        abort_unless($income->type === 'income', 404);
        $this->authorizeEntityId($income->entity_id);
        $validated = $this->validated($request);
        DB::transaction(function () use ($request, $validated, $income): void {
            $oldLine = $income->items()->first();
            if ($oldLine?->item_type === 'product' && $oldLine->item_id) {
                Product::whereKey($oldLine->item_id)
                    ->where('track_inventory', true)
                    ->increment('stock_quantity', $oldLine->quantity);
            }
            $income->items()->delete();
            $this->persist($request, $validated, $income);
        });

        return redirect()->route('income.show', $income)->with('success', 'Income updated successfully.');
    }

    private function persist(Request $request, array $data, ?Transaction $transaction = null): Transaction
    {
        [$itemType, $itemId] = explode(':', $data['item']);
        $entity = Entity::findOrFail($data['entity_id']);
        $this->authorizeEntityId($entity->id);
        $account = Account::findOrFail($data['account_id']);
        $customer = Customer::findOrFail($data['customer_id']);
        if ($account->type !== 'income' || (int) $account->entity_id !== (int) $entity->id) {
            throw ValidationException::withMessages(['account_id' => 'The income account must belong to the selected entity.']);
        }
        if (! $customer->entities()->whereKey($entity->id)->exists()) {
            throw ValidationException::withMessages(['customer_id' => 'This customer is not tagged to the selected entity.']);
        }

        $item = null;
        $itemName = $request->input('custom_item_name', 'Other income');
        if ($itemType === 'service') {
            $item = Service::query()->whereKey($itemId)->where('entity_id', $entity->id)->where('is_active', true)->first();
            $itemName = $item?->name;
        } elseif ($itemType === 'product') {
            $item = Product::query()->whereKey($itemId)->where('entity_id', $entity->id)->where('is_active', true)->first();
            $itemName = $item?->name;
        }
        if ($itemType !== 'custom' && ! $item) {
            throw ValidationException::withMessages(['item' => 'The selected item does not belong to the selected entity.']);
        }

        $quantity = (float) $data['quantity'];
        $unitPrice = (float) $data['unit_price'];
        $total = round($quantity * $unitPrice, 2);
        if ($itemType === 'product' && $item->track_inventory) {
            $product = Product::query()->lockForUpdate()->findOrFail($itemId);
            if ((float) $product->stock_quantity < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock for '.$product->name.'.']);
            }
            $product->decrement('stock_quantity', $quantity);
        }

        $values = [
            'entity_id' => $entity->id, 'customer_id' => $customer->id, 'account_id' => $account->id,
            'created_by' => auth()->id(), 'type' => 'income', 'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null, 'subtotal' => $total, 'tax_amount' => 0,
            'total_amount' => $total, 'payment_method' => $data['payment_method'] ?? null,
            'status' => 'completed', 'currency' => 'EUR',
        ];
        if ($transaction) {
            $transaction->update($values);
        } else {
            $transaction = Transaction::create($values);
            $transaction->update(['transaction_number' => 'INC-'.$transaction->transaction_date->format('Y').'-'.str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT)]);
        }
        $transaction->items()->create([
            'item_type' => $itemType === 'custom' ? null : $itemType, 'item_id' => $itemType === 'custom' ? null : (int) $itemId,
            'item_name' => $itemName ?: 'Other income', 'description' => $data['description'] ?? null,
            'quantity' => $quantity, 'unit_price' => $unitPrice, 'tax_amount' => 0, 'line_total' => $total,
        ]);

        $invoice = Invoice::updateOrCreate(['transaction_id' => $transaction->id], [
            'entity_id' => $entity->id, 'customer_id' => $customer->id,
            'invoice_number' => ($entity->invoice_prefix ?: 'INV').'-'.$transaction->transaction_date->format('Y').'-'.str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT),
            'invoice_date' => $data['transaction_date'], 'status' => 'issued', 'subtotal' => $total,
            'tax_amount' => 0, 'total_amount' => $total, 'email_to' => $customer->email,
        ]);

        if ($request->hasFile('proof')) {
            $this->replaceProof($request, $transaction);
        }

        return $transaction->fresh();
    }

    private function replaceProof(Request $request, Transaction $transaction): void
    {
        foreach ($transaction->attachments()->where('kind', 'payment_proof')->get() as $old) {
            Storage::disk($old->disk)->delete($old->path);
            $old->delete();
        }
        $file = $request->file('proof');
        $path = $file->store('proofs/'.$transaction->transaction_date->format('Y/m'), 'local');
        $transaction->attachments()->create(['uploaded_by' => auth()->id(), 'disk' => 'local', 'path' => $path, 'kind' => 'payment_proof', 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'transaction_date' => ['required', 'date'], 'entity_id' => ['required', Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds())],
            'account_id' => ['required', 'exists:accounts,id'], 'customer_id' => ['required', 'exists:customers,id'],
            'item' => ['required', 'regex:/^(service|product|custom):\d+$/'], 'custom_item_name' => ['required_if:item,custom:0', 'nullable', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'gt:0'], 'unit_price' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:bank_transfer,cash,card,other'], 'description' => ['nullable', 'string', 'max:1000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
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
            'customers' => Customer::query()->whereHas('entities', fn ($query) => $query->whereIn('entities.id', $this->assignedEntityIds()))->where('is_active', true)->orderBy('name')->get(),
            'incomeAccounts' => Account::query()->with('entity')->whereIn('entity_id', $this->assignedEntityIds())->where('type', 'income')->where('is_active', true)->orderBy('name')->get(),
            'services' => Service::query()->with('entity')->whereIn('entity_id', $this->assignedEntityIds())->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->whereIn('entity_id', $this->assignedEntityIds())->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
