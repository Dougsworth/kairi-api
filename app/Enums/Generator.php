<?php

namespace App\Enums;

/** Which model produced an itinerary. Older saved plans came from Claude. */
enum Generator: string
{
    case Claude = 'claude';
    case MiniMax = 'minimax';
}
