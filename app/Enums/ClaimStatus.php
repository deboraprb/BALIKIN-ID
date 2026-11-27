<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case PENDING = 'pending';
    case MORE_INFO_REQUESTED = 'more_info_requested';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case COMPLETED = 'completed';
}
