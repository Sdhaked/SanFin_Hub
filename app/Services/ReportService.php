<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Entity;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const ENTITY_COLUMNS = [
        'personal' => 'Personal',
        'san-drives' => 'San Drives',
        'san-cakes' => 'San Cakes',
        'san-trains' => 'San Trains',
    ];

    /**
     * Return the dashboard/report summary for one entity or all entities.
     */
    public function summary(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $entityId = null,
        ?array $accessibleEntityIds = null,
    ): array {
        [$periodStart, $periodEnd] = $this->normalisePeriod($from, $to);
        $base = $this->baseQuery($periodStart, $periodEnd, $entityId, $accessibleEntityIds);

        $totals = (clone $base)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END), 0) AS expense")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->first();

        $income = (float) ($totals?->income ?? 0);
        $expense = (float) ($totals?->expense ?? 0);

        return [
            'period' => ['from' => $periodStart, 'to' => $periodEnd],
            'entity_id' => $entityId,
            'currency' => $this->currencyFor($base),
            'totals' => [
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
                'transaction_count' => (int) ($totals?->transaction_count ?? 0),
            ],
            'by_entity' => $this->entitySummary($periodStart, $periodEnd, $entityId, $accessibleEntityIds),
            'monthly' => $this->monthlySummary($periodStart, $periodEnd, $entityId, $accessibleEntityIds),
            'expense_heads' => $this->expenseHeadSummary($periodStart, $periodEnd, $entityId, $accessibleEntityIds),
        ];
    }

    /**
     * Build the data matrix used by the audited reference-style master workbook.
     */
    public function consolidatedMonthly(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?array $accessibleEntityIds = null,
    ): array {
        [$periodStart, $periodEnd] = $this->normalisePeriod($from, $to);
        $base = $this->baseQuery($periodStart, $periodEnd, null, $accessibleEntityIds);
        $entities = $this->consolidatedEntities($accessibleEntityIds);
        $entitySlugById = $entities
            ->filter(fn (array $entity): bool => $entity['id'] !== null)
            ->mapWithKeys(fn (array $entity): array => [(int) $entity['id'] => $entity['slug']]);
        $monthExpression = $this->monthExpression('transactions.transaction_date');

        $incomeRows = (clone $base)
            ->where('type', 'income')
            ->whereIn('entity_id', $entitySlugById->keys())
            ->selectRaw($monthExpression.' AS month_key, entity_id, SUM(total_amount) AS amount')
            ->groupByRaw($monthExpression.', entity_id')
            ->get();

        $expenseRows = (clone $base)
            ->where('transactions.type', 'expense')
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->selectRaw($monthExpression.' AS month_key, accounts.name AS expense_head, SUM(transactions.total_amount) AS amount')
            ->groupByRaw($monthExpression.', accounts.name')
            ->get();

        $expenseHeads = Account::query()
            ->expense()
            ->active()
            ->when($accessibleEntityIds !== null, fn (Builder $query): Builder => $query->where(
                fn (Builder $inner): Builder => $inner->whereNull('entity_id')->orWhereIn('entity_id', $accessibleEntityIds),
            ))
            ->pluck('name')
            ->merge($expenseRows->pluck('expense_head'))
            ->filter()
            ->map(fn (string $name): string => trim($name))
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->sortBy(fn (string $name): string => mb_strtolower($name), SORT_NATURAL)
            ->values();

        $incomeLookup = [];
        foreach ($incomeRows as $row) {
            $slug = $entitySlugById->get((int) $row->entity_id);
            if ($slug !== null) {
                $incomeLookup[(string) $row->month_key][$slug] = (float) $row->amount;
            }
        }

        $expenseLookup = [];
        foreach ($expenseRows as $row) {
            $head = trim((string) $row->expense_head);
            $key = mb_strtolower($head);
            $expenseLookup[(string) $row->month_key][$key] = ($expenseLookup[(string) $row->month_key][$key] ?? 0) + (float) $row->amount;
        }

        $months = [];
        foreach ($this->monthKeys($periodStart, $periodEnd) as $monthKey) {
            $incomeByEntity = [];
            foreach ($entities as $entity) {
                $slug = $entity['slug'];
                $incomeByEntity[$slug] = (float) ($incomeLookup[$monthKey][$slug] ?? 0);
            }

            $expensesByHead = [];
            foreach ($expenseHeads as $head) {
                $expensesByHead[$head] = (float) ($expenseLookup[$monthKey][mb_strtolower($head)] ?? 0);
            }

            $months[] = [
                'month' => $monthKey,
                'month_date' => CarbonImmutable::createFromFormat('!Y-m', $monthKey)->startOfMonth(),
                'income' => $incomeByEntity,
                'expenses' => $expensesByHead,
                'total_income' => array_sum($incomeByEntity),
                'total_expenses' => array_sum($expensesByHead),
            ];
        }

        return [
            'period' => ['from' => $periodStart, 'to' => $periodEnd],
            'currency' => $this->currencyFor($base),
            'entities' => $entities->all(),
            'expense_heads' => $expenseHeads->all(),
            'months' => $months,
            'transaction_count' => (clone $base)->count(),
        ];
    }

    /**
     * Load transaction rows for the accountant's detailed income/expense export.
     */
    public function detailedTransactions(
        string $type,
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $entityId = null,
        ?array $accessibleEntityIds = null,
    ): Collection {
        if (! in_array($type, ['income', 'expense'], true)) {
            throw new \InvalidArgumentException('Detailed report type must be income or expense.');
        }

        [$periodStart, $periodEnd] = $this->normalisePeriod($from, $to);

        return $this->baseQuery($periodStart, $periodEnd, $entityId, $accessibleEntityIds)
            ->where('type', $type)
            ->with([
                'entity:id,name,slug',
                'customer:id,name,email,billing_address',
                'account:id,name,category',
                'items:id,transaction_id,item_name,quantity,unit_price,tax_amount,line_total',
            ])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();
    }

    private function entitySummary(string $from, string $to, ?int $entityId, ?array $accessibleEntityIds): array
    {
        $aggregate = $this->baseQuery($from, $to, $entityId, $accessibleEntityIds)
            ->select('entity_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END), 0) AS expense")
            ->selectRaw('COUNT(*) AS transaction_count')
            ->groupBy('entity_id')
            ->get()
            ->keyBy('entity_id');

        $entities = Entity::query()
            ->when($accessibleEntityIds !== null, fn (Builder $query): Builder => $query->whereIn('id', $accessibleEntityIds))
            ->when($entityId, fn (Builder $query): Builder => $query->whereKey($entityId))
            ->when(! $entityId, function (Builder $query) use ($aggregate): void {
                $query->where(function (Builder $inner) use ($aggregate): void {
                    $inner->where('is_active', true);
                    if ($aggregate->isNotEmpty()) {
                        $inner->orWhereIn('id', $aggregate->keys());
                    }
                });
            })
            ->get(['id', 'name', 'slug'])
            ->sortBy(fn (Entity $entity): int => $this->entitySortOrder($entity->slug))
            ->values();

        return $entities->map(function (Entity $entity) use ($aggregate): array {
            $row = $aggregate->get($entity->id);
            $income = (float) ($row?->income ?? 0);
            $expense = (float) ($row?->expense ?? 0);

            return [
                'id' => $entity->id,
                'name' => $entity->name,
                'slug' => $entity->slug,
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
                'transaction_count' => (int) ($row?->transaction_count ?? 0),
            ];
        })->all();
    }

    private function monthlySummary(string $from, string $to, ?int $entityId, ?array $accessibleEntityIds): array
    {
        $monthExpression = $this->monthExpression('transaction_date');
        $aggregate = $this->baseQuery($from, $to, $entityId, $accessibleEntityIds)
            ->selectRaw($monthExpression.' AS month_key')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END), 0) AS expense")
            ->groupByRaw($monthExpression)
            ->get()
            ->keyBy('month_key');

        return collect($this->monthKeys($from, $to))->map(function (string $monthKey) use ($aggregate): array {
            $row = $aggregate->get($monthKey);
            $income = (float) ($row?->income ?? 0);
            $expense = (float) ($row?->expense ?? 0);

            return [
                'month' => $monthKey,
                'label' => CarbonImmutable::createFromFormat('!Y-m', $monthKey)->format('M Y'),
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
            ];
        })->all();
    }

    private function expenseHeadSummary(string $from, string $to, ?int $entityId, ?array $accessibleEntityIds): array
    {
        return $this->baseQuery($from, $to, $entityId, $accessibleEntityIds)
            ->where('transactions.type', 'expense')
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->leftJoin('entities', 'entities.id', '=', 'transactions.entity_id')
            ->selectRaw('accounts.id, accounts.name, accounts.category, entities.name AS entity_name, SUM(transactions.total_amount) AS amount, COUNT(*) AS transaction_count')
            ->groupBy('accounts.id', 'accounts.name', 'accounts.category', 'entities.name')
            ->orderByDesc('amount')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'category' => $row->category,
                'entity_name' => $row->entity_name,
                'amount' => (float) $row->amount,
                'transaction_count' => (int) $row->transaction_count,
            ])
            ->all();
    }

    private function consolidatedEntities(?array $accessibleEntityIds = null): Collection
    {
        $found = Entity::query()
            ->when($accessibleEntityIds !== null, fn (Builder $query): Builder => $query->whereIn('id', $accessibleEntityIds))
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->keyBy('slug');

        $referenceEntities = collect(self::ENTITY_COLUMNS)->map(function (string $label, string $slug) use ($found): array {
            $entity = $found->get($slug);

            return [
                'id' => $entity?->id,
                'name' => $entity?->name ?? $label,
                'slug' => $slug,
            ];
        });

        $additionalEntities = $found
            ->filter(fn (Entity $entity): bool => ! array_key_exists($entity->slug, self::ENTITY_COLUMNS))
            ->map(fn (Entity $entity): array => [
                'id' => $entity->id,
                'name' => $entity->name,
                'slug' => $entity->slug,
            ]);

        return $referenceEntities->merge($additionalEntities);
    }

    private function baseQuery(string $from, string $to, ?int $entityId = null, ?array $accessibleEntityIds = null): Builder
    {
        return Transaction::query()
            ->whereBetween('transactions.transaction_date', [$from, $to])
            ->where('transactions.status', '!=', 'cancelled')
            ->when($accessibleEntityIds !== null, fn (Builder $query): Builder => $query->whereIn('transactions.entity_id', $accessibleEntityIds))
            ->when($entityId, fn (Builder $query): Builder => $query->where('transactions.entity_id', $entityId));
    }

    private function currencyFor(Builder $query): string
    {
        $currencies = (clone $query)
            ->whereNotNull('currency')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->map(fn (string $currency): string => strtoupper($currency))
            ->values();

        return match ($currencies->count()) {
            0 => 'EUR',
            1 => $currencies->first(),
            default => 'MIXED',
        };
    }

    private function normalisePeriod(CarbonInterface|string $from, CarbonInterface|string $to): array
    {
        $start = CarbonImmutable::parse($from)->startOfDay();
        $end = CarbonImmutable::parse($to)->endOfDay();

        if ($start->greaterThan($end)) {
            throw new \InvalidArgumentException('Report start date must not be after the end date.');
        }

        return [$start->toDateString(), $end->toDateString()];
    }

    private function monthKeys(string $from, string $to): array
    {
        $cursor = CarbonImmutable::parse($from)->startOfMonth();
        $lastMonth = CarbonImmutable::parse($to)->startOfMonth();
        $months = [];

        while ($cursor->lessThanOrEqualTo($lastMonth)) {
            $months[] = $cursor->format('Y-m');
            $cursor = $cursor->addMonth();
        }

        return $months;
    }

    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            'sqlsrv' => "FORMAT({$column}, 'yyyy-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    private function entitySortOrder(string $slug): int
    {
        $order = array_flip(array_keys(self::ENTITY_COLUMNS));

        return $order[$slug] ?? 99;
    }
}
