<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'income_account_id',
        'name',
        'sku',
        'category',
        'unit_price',
        'cost_price',
        'unit',
        'stock_quantity',
        'reorder_level',
        'track_inventory',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock_quantity' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'track_inventory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            $entityIsAllowed = Entity::query()
                ->whereKey($product->entity_id)
                ->where('type', 'business')
                ->exists();

            $accountIsValid = Account::query()
                ->whereKey($product->income_account_id)
                ->where('entity_id', $product->entity_id)
                ->where('type', 'income')
                ->exists();

            if (! $entityIsAllowed || ! $accountIsValid) {
                throw new DomainException('Products must belong to a business entity and use that entity\'s income account.');
            }
        });
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'income_account_id');
    }

    public function transactionItems(): MorphMany
    {
        return $this->morphMany(TransactionItem::class, 'item');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('track_inventory', true)
            ->whereColumn('stock_quantity', '<=', 'reorder_level');
    }
}
