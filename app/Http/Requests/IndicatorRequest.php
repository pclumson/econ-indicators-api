<?php

namespace App\Http\Requests;

use App\Enums\Frequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndicatorRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'code' => [$required, 'string', 'max:32', 'regex:/\A[A-Z0-9_]+\z/', Rule::unique('indicators')->ignore($this->route('indicator'))],
            'name' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit' => [$required, 'string', 'max:64'],
            'frequency' => [$required, Rule::enum(Frequency::class)],
            'source' => ['nullable', 'string', 'max:255'],
        ];
    }
}
