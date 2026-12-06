<?php

declare(strict_types=1);

namespace App\Enums;

enum FindingStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Retest = 'retest';
    case Closed = 'closed';
    case RiskAccepted = 'risk_accepted';
    case FalsePositive = 'false_positive';
}
