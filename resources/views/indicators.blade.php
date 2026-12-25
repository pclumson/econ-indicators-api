<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $selected ? $selected->name.' – ' : '' }}{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<header><p>{{ config('app.name') }}</p></header>

<main id="main" tabindex="-1">
    <h1>{{ $selected->name ?? 'Economic indicators' }}</h1>

    @if ($selected === null)
        <p>No indicators have been added yet.</p>
    @else
        @if ($selected->description)
            <p>{{ $selected->description }}</p>
        @endif

        <form method="get" action="{{ route('indicators') }}" aria-label="Choose data">
            <div>
                <label for="indicator">Indicator</label>
                <select id="indicator" name="indicator">
                    @foreach ($indicators as $indicator)
                        <option value="{{ $indicator->code }}" @selected($indicator->is($selected))>{{ $indicator->name }}</option>
                    @endforeach
                </select>
            </div>
            @foreach (['from' => 'From', 'to' => 'To'] as $field => $label)
                <div>
                    <label for="{{ $field }}">{{ $label }}</label>
                    <input type="date" id="{{ $field }}" name="{{ $field }}" value="{{ $filters[$field] ?? '' }}"
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                    @error($field)
                        <p class="error" id="{{ $field }}-error">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <button type="submit">Show data</button>
        </form>

        @if ($ranges)
            <nav class="ranges" aria-label="Quick date ranges">
                @foreach ($ranges as $label => $from)
                    <a href="{{ route('indicators', array_filter(['indicator' => $selected->code, 'from' => $from])) }}"
                        @if ($errors->isEmpty() && ($filters['from'] ?? null) === $from && empty($filters['to'])) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        @if ($points?->isEmpty())
            <p>No data in this date range.</p>
        @elseif ($points)
            @php
                $high = $series->sortByDesc(1)->first();
                $low = $series->sortBy(1)->first();
                $latest = $series->last();
            @endphp
            <figure>
                <h2>{{ $selected->unit }}, {{ $series->first()[0] }} to {{ $latest[0] }}</h2>
                <figcaption>
                    Latest {{ number_format($latest[1], 2) }}.
                    High {{ number_format($high[1], 2) }} on {{ $high[0] }}.
                    Low {{ number_format($low[1], 2) }} on {{ $low[0] }}.
                </figcaption>
                <div id="chart" role="slider" tabindex="0" hidden data-unit="{{ $selected->unit }}"
                    aria-label="{{ $selected->name }} chart. Use the arrow keys to read each value."
                    aria-valuemin="0" aria-valuemax="0" aria-valuenow="0"></div>
                <script type="application/json" id="chart-data">@json($series)</script>
                <script src="{{ asset('js/chart.js') }}?v={{ filemtime(public_path('js/chart.js')) }}" defer></script>
                <p>
                    <a href="{{ route('data-points.csv', ['indicator' => $selected, ...array_filter(['from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null])]) }}" download>Download this data as CSV</a>
                </p>
            </figure>

            <table id="data">
                <caption>
                    {{ $selected->name }}, {{ $selected->frequency->value }}, newest first.
                    Showing {{ number_format($points->firstItem()) }} to {{ number_format($points->lastItem()) }}
                    of {{ number_format($points->total()) }}.
                    @if ($selected->source) Source: {{ $selected->source }}. @endif
                </caption>
                <thead>
                    <tr><th scope="col">Date</th><th scope="col" class="number">{{ $selected->unit }}</th></tr>
                </thead>
                <tbody>
                    @foreach ($points as $point)
                        <tr>
                            <th scope="row"><time datetime="{{ $point->observed_on }}">{{ $point->observed_on }}</time></th>
                            <td class="number">{{ number_format((float) $point->value, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($points->hasPages())
                <nav aria-label="Pages">
                    @if ($points->previousPageUrl())
                        <a href="{{ $points->previousPageUrl() }}" rel="prev">Newer data</a>
                    @endif
                    <span>Page {{ $points->currentPage() }} of {{ $points->lastPage() }}</span>
                    @if ($points->nextPageUrl())
                        <a href="{{ $points->nextPageUrl() }}" rel="next">Older data</a>
                    @endif
                </nav>
            @endif
        @endif
    @endif
</main>
</body>
</html>
