<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndicatorRequest;
use App\Http\Resources\IndicatorResource;
use App\Models\Indicator;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IndicatorController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return IndicatorResource::collection(Indicator::orderBy('code')->paginate(50));
    }

    public function store(IndicatorRequest $request): IndicatorResource
    {
        return new IndicatorResource(Indicator::create($request->validated()));
    }

    public function show(Indicator $indicator): IndicatorResource
    {
        return new IndicatorResource($indicator);
    }

    public function update(IndicatorRequest $request, Indicator $indicator): IndicatorResource
    {
        $indicator->update($request->validated());

        return new IndicatorResource($indicator);
    }

    public function destroy(Indicator $indicator): Response
    {
        $indicator->delete();

        return response()->noContent();
    }
}
