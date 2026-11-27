<?php

namespace App\Enums;

enum ReportStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case REJECTED = 'rejected';
}
