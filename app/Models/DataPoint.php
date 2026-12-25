<?php

namespace App\Models;

use Database\Factories\DataPointFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * observed_on is deliberately left as a Y-m-d string: a date cast would write a
 * time component on SQLite and break range and uniqueness comparisons there.
 */
#[Fillable(['observed_on', 'value'])]
class DataPoint extends Model
{
    /** @use HasFactory<DataPointFactory> */
    use HasFactory;

    /** @return BelongsTo<Indicator, $this> */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }

    /** @param Builder<self> $query */
    public function scopeObservedBetween(Builder $query, ?string $from, ?string $to): void
    {
        $query
            ->when($from, fn (Builder $q) => $q->where('observed_on', '>=', $from))
            ->when($to, fn (Builder $q) => $q->where('observed_on', '<=', $to));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'decimal:4'];
    }
}
