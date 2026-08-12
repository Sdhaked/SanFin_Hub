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

        $income = (clone $base)->where('type', 'income')->sum('total_amount');
        $expense = (clone $base)->where('type', 'expense')->sum('total_amount');
        $entities = Entity::query()->whereIn('id', $this->assignedEntityIds())->where('is_active', true)->orderBy('id')->get();
        $entitySummary = $entities->map(function (Entity $entity) use ($month): array {
            $query = Transaction::query()->where('entity_id', $entity->id)
                ->whereBetween('transaction_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
            $income = (clone $query)->where('type', 'income')->sum('total_amount');
            $expense = (clone $query)->where('type', 'expense')->sum('total_amount');

            return ['name' => $entity->name, 'income' => $income, 'expense' => $expense, 'net' => $income - $expense];
        });

        $recentTransactions = Transaction::query()->with('entity')->whereIn('entity_id', $this->assignedEntityIds())->latest('transaction_date')->latest('id')->limit(10)->get();
        $alerts = $alertService->all($this->assignedEntityIds());

        return view('dashboard', compact('entities', 'entitySummary', 'recentTransactions', 'alerts') + [
            'summary' => ['income' => $income, 'expense' => $expense, 'net' => $income - $expense],
        ]);
    }
}
