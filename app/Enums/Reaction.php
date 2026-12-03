<?php

namespace App\Enums;

enum Reaction: string
{
    use HasOptions;

    case Like = 'like';
    case Bravo = 'bravo';
    case Support = 'support';
    case Insightful = 'insightful';

    public function label(): string
    {
        return match ($this) {
            self::Like => 'J’aime',
            self::Bravo => 'Bravo',
            self::Support => 'Soutien',
            self::Insightful => 'Instructif',
        };
    }
}
