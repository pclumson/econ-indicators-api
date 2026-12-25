<?php

namespace App\Http\Controllers;

use App\Models\Indicator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BrowseController extends Controller
{
    public function __invoke(Request $request): View
    {
        $indicators = Indicator::orderBy('name')->get();

        // Errors are rendered on this same page: redirecting back would loop on a bad URL.
        $validator = Validator::make($request->query(), [
            'indicator' => ['nullable', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $filters = $validator->valid();

        $selected = isset($filters['indicator'])
            ? $indicators->firstWhere('code', $filters['indicator']) ?? abort(404)
            : $indicators->first();

        $points = $validator->fails() ? null : $selected?->dataPoints()
            ->observedBetween($filters['from'] ?? null, $filters['to'] ?? null)
            ->orderByDesc('observed_on')
            ->paginate(50)
            ->withQueryString()
            ->fragment('data');

        // The chart shows the whole range, not just the current page of the table.
        $series = $validator->fails() ? collect() : $selected?->dataPoints()
            ->observedBetween($filters['from'] ?? null, $filters['to'] ?? null)
            ->orderBy('observed_on')
            ->toBase()
            ->get(['observed_on', 'value'])
            ->map(fn (object $row) => [$row->observed_on, (float) $row->value]);

        return view('indicators', [
            'indicators' => $indicators,
            'selected' => $selected,
            'points' => $points,
            'series' => $series,
            'filters' => $filters,
            'ranges' => $this->ranges($selected),
        ])->withErrors($validator);
    }

    /**
     * Start dates for the quick ranges, counted back from the newest data point
     * so that they are never empty when a series is out of date.
     *
     * @return array<string, ?string>
     */
    private function ranges(?Indicator $indicator): array
    {
        $latest = $indicator?->dataPoints()->max('observed_on');

        if ($latest === null) {
            return [];
        }

        $yearsBack = fn (int $years) => CarbonImmutable::parse($latest)->subYearsNoOverflow($years)->toDateString();

        return [
            '1 year' => $yearsBack(1),
            '5 years' => $yearsBack(5),
            '10 years' => $yearsBack(10),
            'All' => null,
        ];
    }
}
