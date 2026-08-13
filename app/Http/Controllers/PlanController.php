<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExtractRequest;
use App\Http\Requests\PlanRequest;
use App\Http\Resources\ItineraryResource;
use App\Http\Resources\VendorResource;
use App\Services\ItineraryPlanner;
use App\Services\ReelScraper;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function extract(ExtractRequest $request, ReelScraper $scraper): JsonResponse
    {
        return response()->json([
            'post' => $scraper->scrape($request->string('url'))->toArray(),
        ]);
    }

    public function store(PlanRequest $request, ReelScraper $scraper, ItineraryPlanner $planner): JsonResponse
    {
        $post = $request->filled('url')
            ? $scraper->scrape($request->string('url'))
            : null;

        $itinerary = $planner->generate($post, $request->input('interests'));

        return response()->json([
            'itinerary' => new ItineraryResource($itinerary),
            'vendors' => VendorResource::collection($itinerary->vendors),
        ]);
    }
}
