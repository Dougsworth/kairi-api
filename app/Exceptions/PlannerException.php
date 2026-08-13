<?php

namespace App\Exceptions;

class PlannerException extends ApiException
{
    protected int $status = 502;
}
