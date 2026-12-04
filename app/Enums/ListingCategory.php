<?php

namespace App\Enums;

enum ListingCategory: string
{
    use HasOptions;

    case PracticeTransfer = 'practice_transfer';
    case Equipment = 'equipment';
    case Premises = 'premises';
    case Partnership = 'partnership';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PracticeTransfer => 'Cession de cabinet ou d’officine',
            self::Equipment => 'Matériel et équipement',
            self::Premises => 'Local à louer ou à partager',
            self::Partnership => 'Association / collaboration',
            self::Other => 'Autre',
        };
    }
}
