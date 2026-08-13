<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmTripRequest;
use App\Http\Resources\ItineraryResource;
use App\Http\Resources\TripResource;
use App\Models\Itinerary;
use App\Models\Trip;
use App\Services\TripConfirmer;
use Illuminate\Http\JsonResponse;

class TripController extends Controller
{
    /**
     * The whole trip in one call: books the flight where Duffel is configured,
     * records every matched vendor as a lead, and returns a cost breakdown.
     */
    public function confirm(ConfirmTripRequest $request, TripConfirmer $confirmer): JsonResponse
    {
        $itinerary = Itinerary::with('vendors')->find($request->string('itineraryId'));

        if (! $itinerary) {
            return response()->json(['error' => 'Itinerary not found.'], 404);
        }

        $trip = $confirmer->confirm(
            $itinerary,
            $request->passengerName(),
            $request->email(),
            $request->origin(),
        );

        return response()->json(['trip' => new TripResource($trip)]);
    }

    /**
     * One trip.
     *
     * The confirmed trip with its cost lines and the itinerary it came from.
     */
    public function show(string $id): JsonResponse
    {
        $trip = Trip::with(['lines', 'itinerary.schedule', 'itinerary.vendors'])->find($id);

        if (! $trip) {
            return response()->json(['error' => 'Trip not found.'], 404);
        }

        return response()->json([
            'trip' => new TripResource($trip),
            'itinerary' => $trip->itinerary ? new ItineraryResource($trip->itinerary) : null,
        ]);
    }
}
