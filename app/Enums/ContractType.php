<?php

namespace App\Enums;

enum ContractType: string
{
    use HasOptions;

    case Permanent = 'permanent';
    case FixedTerm = 'fixed_term';
    case Replacement = 'replacement';
    case OnCall = 'on_call';
    case Internship = 'internship';
    case Partnership = 'partnership';
    case Freelance = 'freelance';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'CDI',
            self::FixedTerm => 'CDD',
            self::Replacement => 'Remplacement',
            self::OnCall => 'Garde / Astreinte',
            self::Internship => 'Stage',
            self::Partnership => 'Association / Collaboration',
            self::Freelance => 'Vacation / Libéral',
        };
    }
}
