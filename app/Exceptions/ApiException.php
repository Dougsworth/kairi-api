<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Errors the traveller is allowed to see. Anything not extending this renders
 * as a generic 500 so internal detail never leaks into a response.
 */
abstract class ApiException extends Exception
{
    protected int $status = 502;

    public function status(): int
    {
        return $this->status;
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['error' => $this->getMessage()], $this->status);
    }
}
