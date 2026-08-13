<?php

namespace App\Exceptions;

/** The model ran out of output tokens mid-answer — retry with a bigger budget. */
class TruncatedException extends PlannerException
{
    public function __construct(string $message = 'AI response was cut short — try again.')
    {
        parent::__construct($message);
    }
}
