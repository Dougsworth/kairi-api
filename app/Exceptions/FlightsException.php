<?php

namespace App\Exceptions;

class FlightsException extends ApiException
{
    public function __construct(string $message, int $status = 502)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}
