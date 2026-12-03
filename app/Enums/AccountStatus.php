<?php

namespace App\Enums;

enum AccountStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de vérification',
            self::Approved => 'Vérifié',
            self::Rejected => 'Refusé',
            self::Suspended => 'Suspendu',
        };
    }
}
