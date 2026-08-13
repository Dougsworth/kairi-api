<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Http\Resources\VendorResource;
use App\Services\KairiChat;
use App\Support\Places;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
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

    public function places(): JsonResponse
    {
        return response()->json(['places' => Places::all()]);
    }
}
