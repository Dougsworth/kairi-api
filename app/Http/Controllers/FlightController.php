<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightBookRequest;
use App\Http\Requests\FlightSearchRequest;
use App\Services\DuffelFlights;
use Illuminate\Http\JsonResponse;

class FlightController extends Controller
{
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
