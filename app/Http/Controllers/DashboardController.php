<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Models\Transaction;
use App\Services\AlertService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AlertService $alertService)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'entity_id' => ['nullable', 'integer', Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds())],
        ]);
        $month = Carbon::createFromFormat('Y-m', $request->input('month', now()->format('Y-m')))->startOfMonth();
        $entityId = $request->integer('entity_id') ?: null;
        $base = Transaction::query()
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->when($entityId, fn ($query) => $query->where('entity_id', $entityId));

        $totals = (clone $base)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END), 0) AS expense")
            ->first();
        $income = (float) ($totals?->income ?? 0);
        $expense = (float) ($totals?->expense ?? 0);
        $entities = Entity::query()->whereIn('id', $this->assignedEntityIds())->where('is_active', true)->orderBy('id')->get();
        $summaryEntities = $entityId ? $entities->where('id', $entityId) : $entities;
        $entityAggregates = Transaction::query()
            ->whereIn('entity_id', $summaryEntities->pluck('id'))
            ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->select('entity_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END), 0) AS expense")
            ->groupBy('entity_id')
            ->get()
            ->keyBy('entity_id');
        $entitySummary = $summaryEntities->map(function (Entity $entity) use ($entityAggregates): array {
            $row = $entityAggregates->get($entity->id);
            $income = (float) ($row?->income ?? 0);
            $expense = (float) ($row?->expense ?? 0);

            return ['name' => $entity->name, 'income' => $income, 'expense' => $expense, 'net' => $income - $expense];
        });

        $recentTransactions = Transaction::query()
            ->with('entity')
            ->whereIn('entity_id', $this->assignedEntityIds())
            ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->when($entityId, fn ($query) => $query->where('entity_id', $entityId))
            ->latest('transaction_date')
            ->latest('id')
            ->limit(10)
            ->get();
        $alerts = $alertService->all($entityId ? [$entityId] : $this->assignedEntityIds());

        return view('dashboard', compact('entities', 'entitySummary', 'recentTransactions', 'alerts') + [
            'summary' => ['income' => $income, 'expense' => $expense, 'net' => $income - $expense],
        ]);
    }
}
