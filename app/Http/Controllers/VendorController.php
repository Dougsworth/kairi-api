<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactVendorRequest;
use App\Http\Requests\StoreVendorRequest;
use App\Http\Resources\LeadResource;
use App\Http\Resources\VendorResource;
use App\Models\Lead;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VendorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vendors = Vendor::query()
            ->ofType($request->query('type'))
            ->inParish($request->query('parish'))
            ->orderByDesc('verified')
            ->orderBy('name')
            ->get();

        return response()->json(['vendors' => VendorResource::collection($vendors)]);
    }

    public function store(StoreVendorRequest $request): JsonResponse
    {
        $vendor = Vendor::create([
            'id' => 'v-'.substr(Str::uuid()->toString(), 0, 8),
            ...$request->safe()->except('priceFrom'),
            'price_from' => $request->input('priceFrom'),
            // Real vendors start unverified; verification is a human decision.
            'verified' => false,
            'reviews' => 0,
        ]);

        return response()->json(['vendor' => new VendorResource($vendor)], 201);
    }

    public function contact(ContactVendorRequest $request, string $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return response()->json(['error' => 'Vendor not found.'], 404);
        }

        $lead = Lead::create([
            'id' => 'lead-'.substr(Str::uuid()->toString(), 0, 8),
            'vendor_id' => $vendor->id,
            'itinerary_id' => $request->input('itineraryId'),
            'name' => $request->input('name'),
            'contact' => $request->string('contact'),
            'message' => $request->input('message'),
        ]);

        $firstName = Str::before($vendor->name, ' ');
        $via = $request->filled('itineraryId') ? ' via my trip plan' : '';
        $note = $request->input('message') ?: 'I would love to book with you.';

        return response()->json([
            'ok' => true,
            'lead' => new LeadResource($lead),
            'whatsappLink' => $vendor->whatsappLink("Hi {$firstName}! Found you on Kairi{$via} — {$note}"),
        ]);
    }
}
