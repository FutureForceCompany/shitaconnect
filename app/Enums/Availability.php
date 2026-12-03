<?php

namespace App\Enums;

/**
 * What a member is open to, shown as a badge on the profile.
 */
enum Availability: string
{
    use HasOptions;

    case Replacement = 'replacement';
    case Shifts = 'shifts';
    case Opportunities = 'opportunities';
    case Hiring = 'hiring';

    public function label(): string
    {
        return match ($this) {
            self::Replacement => 'Disponible pour des remplacements',
            self::Shifts => 'Disponible pour des gardes',
            self::Opportunities => 'À l’écoute d’opportunités',
            self::Hiring => 'Recrute',
        };
    }
}
