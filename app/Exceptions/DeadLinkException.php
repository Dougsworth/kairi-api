<?php

namespace App\Exceptions;

/** The pasted link points at a video that is deleted, private, or mistyped. */
class DeadLinkException extends ApiException
{
    protected int $status = 422;

    public function __construct(string $message = "Couldn't read this link — the video looks deleted, private, or mistyped.")
    {
        parent::__construct($message);
    }
}
