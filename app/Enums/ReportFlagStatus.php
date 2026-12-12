<?php

namespace App\Enums;

enum ReportFlagStatus: string
{
    case OPEN = 'open';
    case RESOLVED = 'resolved';
    case DISMISSED = 'dismissed';
}
