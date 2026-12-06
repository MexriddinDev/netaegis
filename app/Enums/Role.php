<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Auditor = 'auditor';
    case Engineer = 'engineer';
    case Manager = 'manager';

    public function canManageAssessments(): bool
    {
        return in_array($this, [self::Admin, self::Auditor], true);
    }

    public function canGenerateReports(): bool
    {
        return in_array($this, [self::Admin, self::Auditor, self::Manager], true);
    }

    public function canViewReports(): bool
    {
        return true;
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator', self::Auditor => 'Auditor', self::Engineer => 'Tarmoq muhandisi', self::Manager => 'Rahbar'
        };
    }
}
