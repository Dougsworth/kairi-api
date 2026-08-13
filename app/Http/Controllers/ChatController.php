<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Http\Resources\VendorResource;
use App\Services\KairiChat;
use App\Support\Places;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    /**
     * Chat with Kairi.
     *
     * Takes a message and optional history; returns Kairi's reply, a read on the
     * vibe, the interests it picked up, map pins, and suggested next actions. When
     * the reply suggests finding guides, vendors near those pins ride along.
     */
    public function __invoke(ChatRequest $request, KairiChat $chat): JsonResponse
    {
        $result = $chat->reply(
            $request->string('message'),
            $request->input('history', [])
        );

        // When Kairi suggests finding guides, attach ones near the pinned places.
        $guides = in_array('find_guides', $result['suggestedActions'], true)
            ? $chat->guidesFor(array_column($result['places'], 'parish'))
            : collect();

        return response()->json([
            ...$result,
            'guides' => VendorResource::collection($guides),
        ]);
    }

    /**
     * Curated places.
     *
     * The map pins Kairi plans around, with coordinates. Static and public — cache it.
     */
    public function places(): JsonResponse
    {
        return response()->json(['places' => Places::all()]);
    }
}
