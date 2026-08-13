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
    /**
     * Read a reel.
     *
     * Takes an Instagram or TikTok URL and returns the caption, author, hashtags and
     * thumbnail — without spending a planning call.
     */
    public function extract(ExtractRequest $request, ReelScraper $scraper): JsonResponse
    {
        return response()->json([
            'post' => $scraper->scrape($request->string('url'))->toArray(),
        ]);
    }

    /**
     * Build an itinerary.
     *
     * A reel URL or a list of interests in; a saved, shareable day-by-day plan out,
     * with local vendors already matched to it.
     */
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
