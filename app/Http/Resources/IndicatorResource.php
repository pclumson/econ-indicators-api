<?php

namespace App\Http\Resources;

use App\Models\Indicator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Indicator */
class IndicatorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'unit' => $this->unit,
            'frequency' => $this->frequency,
            'source' => $this->source,
            'updated_at' => $this->updated_at,
        ];
    }
}
