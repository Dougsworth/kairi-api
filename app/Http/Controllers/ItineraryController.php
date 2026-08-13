<?php

namespace App\Http\Controllers;

use App\Http\Resources\ItineraryResource;
use App\Http\Resources\VendorResource;
use App\Models\Itinerary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ItineraryController extends Controller
{
    /**
     * Recent itineraries.
     *
     * Newest first. `?limit=` defaults to 20 and is capped at 100.
     */
    public function index(Request $request): JsonResponse
    {
        $limit = min((int) $request->query('limit', 20) ?: 20, 100);

        $itineraries = Itinerary::query()
            ->with(['schedule', 'vendors'])
            ->latest()
            ->limit($limit)
            ->get();

        return response()->json([
            'itineraries' => ItineraryResource::collection($itineraries),
        ]);
    }

    /**
     * One itinerary.
     *
     * The plan with its day-by-day schedule and matched vendors. Public on purpose:
     * a shared trip link has to open for someone with no app installed.
     */
    public function show(string $id): JsonResponse
    {
        $itinerary = Itinerary::with(['schedule', 'vendors'])->find($id);

        if (! $itinerary) {
            return response()->json(['error' => 'Itinerary not found.'], 404);
        }

        return response()->json([
            'itinerary' => new ItineraryResource($itinerary),
            'vendors' => VendorResource::collection($itinerary->vendors),
        ]);
    }

    /** The trip as a calendar file — one all-day event per day of the plan. */
    public function calendar(Request $request, string $id): Response|JsonResponse
    {
        $itinerary = Itinerary::with('schedule')->find($id);

        if (! $itinerary) {
            return response()->json(['error' => 'Itinerary not found.'], 404);
        }

        $startParam = $request->query('start');
        $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $startParam)
            ? \Illuminate\Support\Carbon::parse("{$startParam} 00:00:00", 'UTC')
            : now('UTC')->addDays(21);

        $events = $itinerary->schedule->map(function ($day) use ($itinerary, $start) {
            $dayStart = $start->copy()->addDays($day->day - 1);

            $description = collect([
                "Morning: {$day->morning}",
                "Afternoon: {$day->afternoon}",
                "Evening: {$day->evening}",
                $day->tips ? "Tip: {$day->tips}" : null,
            ])->filter()->implode("\n");

            return implode("\r\n", [
                'BEGIN:VEVENT',
                "UID:{$itinerary->id}-day{$day->day}@kairi.app",
                'DTSTAMP:'.now('UTC')->format('Ymd').'T000000Z',
                'DTSTART;VALUE=DATE:'.$dayStart->format('Ymd'),
                'DTEND;VALUE=DATE:'.$dayStart->copy()->addDay()->format('Ymd'),
                'SUMMARY:'.$this->escape("Day {$day->day}: {$day->title} ({$itinerary->title})"),
                'LOCATION:'.$this->escape($day->location),
                'DESCRIPTION:'.$this->escape($description),
                'END:VEVENT',
            ]);
        });

        $ics = collect(['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Kairi//Trip//EN'])
            ->concat($events)
            ->push('END:VCALENDAR')
            ->implode("\r\n");

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"kairi-{$itinerary->id}.ics\"",
        ]);
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $value);
    }
}
