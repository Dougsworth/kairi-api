<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightBookRequest;
use App\Http\Requests\FlightSearchRequest;
use App\Services\DuffelFlights;
use Illuminate\Http\JsonResponse;

class FlightController extends Controller
{
    /**
     * Search flights.
     *
     * Duffel sandbox offers for an origin, destination and dates. Responses carry
     * `sandbox: true` — these are real API calls against test inventory.
     */
    public function search(FlightSearchRequest $request, DuffelFlights $flights): JsonResponse
    {
        $offers = $flights->search(
            strtoupper($request->string('origin')),
            strtoupper($request->string('destination')),
            $request->string('departureDate'),
            $request->input('returnDate'),
        );

        return response()->json(['offers' => $offers, 'sandbox' => true]);
    }

    /**
     * Book a flight offer.
     *
     * Books an offer from a search against the Duffel sandbox. No ticket is issued
     * and no card is charged.
     */
    public function book(FlightBookRequest $request, DuffelFlights $flights): JsonResponse
    {
        $booking = $flights->book(
            $request->string('offerId'),
            $request->string('givenName'),
            $request->string('familyName'),
            $request->string('email'),
        );

        return response()->json(['booking' => $booking, 'sandbox' => true]);
    }
}
