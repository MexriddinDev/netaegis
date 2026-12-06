<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Reporting = 'reporting';
    case Completed = 'completed';
    case Archived = 'archived';
}
