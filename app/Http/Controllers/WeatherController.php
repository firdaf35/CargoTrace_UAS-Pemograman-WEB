<?php

namespace App\Http\Controllers;

use App\Services\WeatherForecastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON endpoints used by the weather panel on the Tracking page. */
class WeatherController extends Controller
{
    public function __construct(private WeatherForecastService $weather) {}

    public function search(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']])['q'];
        $results = $this->weather->search($q);

        return $results === null
            ? response()->json(['message' => 'City search service is unavailable. Please try again.'], 503)
            : response()->json(['results' => $results]);
    }

    public function data(Request $request): JsonResponse
    {
        $v = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $data = $this->weather->forecast((float) $v['lat'], (float) $v['lng']);

        return $data === null
            ? response()->json(['message' => 'Weather service is unavailable. Please try again.'], 503)
            : response()->json(['data' => $data]);
    }
}
