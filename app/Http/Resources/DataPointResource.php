<?php

namespace App\Http\Resources;

use App\Models\DataPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DataPoint */
class DataPointResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'observed_on' => $this->observed_on,
            // A string, so that clients do not lose decimal precision.
            'value' => $this->value,
        ];
    }
}
