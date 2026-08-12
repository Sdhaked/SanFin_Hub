<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'income_account_id',
        'name',
        'code',
        'default_rate',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Service $service): void {
            $entityIsAllowed = Entity::query()
                ->whereKey($service->entity_id)
                ->whereIn('slug', ['san-drives', 'san-trains'])
                ->exists();

            $accountIsValid = Account::query()
                ->whereKey($service->income_account_id)
                ->where('entity_id', $service->entity_id)
                ->where('type', 'income')
                ->exists();

            if (! $entityIsAllowed || ! $accountIsValid) {
                throw new DomainException('Services must belong to San Drives or San Trains and use that entity\'s income account.');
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
}
