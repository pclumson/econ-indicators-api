<?php

namespace App\Models;

use App\Enums\Frequency;
use Database\Factories\IndicatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'unit', 'frequency', 'source'])]
class Indicator extends Model
{
    /** @use HasFactory<IndicatorFactory> */
    use HasFactory;

    /** @return HasMany<DataPoint, $this> */
    public function dataPoints(): HasMany
    {
        return $this->hasMany(DataPoint::class);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['frequency' => Frequency::class];
    }
}
