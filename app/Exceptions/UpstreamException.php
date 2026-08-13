<?php

namespace App\Exceptions;

class UpstreamException extends ApiException
{
    protected int $status = 502;

    public function __construct(string $message = 'Could not reach the platform to read the post.')
    {
        parent::__construct($message);
    }
}
