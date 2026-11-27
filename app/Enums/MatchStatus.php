<?php

namespace App\Enums;

enum MatchStatus: string
{
    case PROPOSED = 'proposed';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case EXPIRED = 'expired';
}
