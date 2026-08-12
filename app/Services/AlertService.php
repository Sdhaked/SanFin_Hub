<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AlertService
{
    /**
     * @param  list<int>|null  $entityIds
     */
    public function all(?array $entityIds = null): Collection
    {
        $alerts = collect();

        if (! Schema::hasTable('products')) {
            return $alerts;
        }

        Product::query()
            ->with('entity:id,name')
            ->when($entityIds !== null, fn ($query) => $query->whereIn('entity_id', $entityIds))
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->orderBy('stock_quantity')
            ->limit(25)
            ->get()
            ->each(fn (Product $product) => $alerts->push([
                'level' => 'Stock',
                'title' => 'Low stock: '.$product->name,
                'message' => $product->entity->name.' — '.number_format((float) $product->stock_quantity, 2).' remaining; alert level is '.number_format((float) $product->reorder_level, 2).'.',
                'url' => route('products.edit', $product),
            ]));

        Transaction::query()
            ->when($entityIds !== null, fn ($query) => $query->whereIn('entity_id', $entityIds))
            ->where('type', 'expense')
            ->whereDoesntHave('attachments', fn ($query) => $query->where('kind', 'expense_proof'))
            ->latest('transaction_date')
            ->limit(25)
            ->get()
            ->each(fn (Transaction $transaction) => $alerts->push([
                'level' => 'Proof',
                'title' => 'Expense proof missing',
                'message' => $transaction->transaction_number.' needs a bill or receipt.',
                'url' => route('expenses.edit', $transaction),
            ]));

        Invoice::query()
            ->when($entityIds !== null, fn ($query) => $query->whereIn('entity_id', $entityIds))
            ->whereIn('status', ['draft', 'issued'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->latest('due_date')
            ->limit(25)
            ->get()
            ->each(fn (Invoice $invoice) => $alerts->push([
                'level' => 'Invoice',
                'title' => 'Invoice overdue',
                'message' => $invoice->invoice_number.' was due '.$invoice->due_date->format('d M Y').'.',
                'url' => route('invoices.pdf', $invoice),
            ]));

        return $alerts;
    }
}
