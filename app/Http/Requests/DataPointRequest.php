<?php

namespace App\Http\Requests;

use App\Models\Indicator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DataPointRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $indicator = $this->route('indicator');
        assert($indicator instanceof Indicator);

        return [
            'observed_on' => [
                $required,
                'date_format:Y-m-d',
                Rule::unique('data_points')
                    ->where('indicator_id', $indicator->id)
                    ->ignore($this->route('data_point')),
            ],
            // Matches the decimal(18, 4) column.
            'value' => [$required, 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999'],
        ];
    }
}
