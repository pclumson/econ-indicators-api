<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataPointFilterRequest;
use App\Http\Requests\DataPointRequest;
use App\Http\Resources\DataPointResource;
use App\Models\DataPoint;
use App\Models\Indicator;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataPointController extends Controller
{
    public function index(DataPointFilterRequest $request, Indicator $indicator): AnonymousResourceCollection
    {
        $points = $indicator->dataPoints()
            ->observedBetween($request->validated('from'), $request->validated('to'))
            ->orderBy('observed_on', $request->validated('order') ?? 'desc')
            ->paginate((int) ($request->validated('per_page') ?? 100))
            ->withQueryString();

        return DataPointResource::collection($points);
    }

    public function csv(DataPointFilterRequest $request, Indicator $indicator): StreamedResponse
    {
        $points = $indicator->dataPoints()
            ->observedBetween($request->validated('from'), $request->validated('to'))
            ->orderBy('observed_on', $request->validated('order') ?? 'asc');

        return response()->streamDownload(function () use ($points) {
            echo "observed_on,value\n";
            foreach ($points->cursor() as $point) {
                echo "{$point->observed_on},{$point->value}\n";
            }
        }, "{$indicator->code}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(DataPointRequest $request, Indicator $indicator): DataPointResource
    {
        return new DataPointResource($indicator->dataPoints()->create($request->validated()));
    }

    public function show(Indicator $indicator, DataPoint $dataPoint): DataPointResource
    {
        return new DataPointResource($dataPoint);
    }

    public function update(DataPointRequest $request, Indicator $indicator, DataPoint $dataPoint): DataPointResource
    {
        $dataPoint->update($request->validated());

        return new DataPointResource($dataPoint);
    }

    public function destroy(Indicator $indicator, DataPoint $dataPoint): Response
    {
        $dataPoint->delete();

        return response()->noContent();
    }
}
