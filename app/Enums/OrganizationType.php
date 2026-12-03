<?php

namespace App\Enums;

enum OrganizationType: string
{
    use HasOptions;

    case Hospital = 'hospital';
    case Clinic = 'clinic';
    case Practice = 'practice';
    case Pharmacy = 'pharmacy';
    case Laboratory = 'laboratory';
    case Imaging = 'imaging';
    case University = 'university';
    case ProfessionalBody = 'professional_body';
    case Association = 'association';
    case PharmaCompany = 'pharma_company';
    case Wholesaler = 'wholesaler';
    case PublicBody = 'public_body';
    case Insurer = 'insurer';

    public function label(): string
    {
        return match ($this) {
            self::Hospital => 'Hôpital / CHU',
            self::Clinic => 'Clinique',
            self::Practice => 'Cabinet',
            self::Pharmacy => 'Pharmacie',
            self::Laboratory => 'Laboratoire d’analyses',
            self::Imaging => 'Centre d’imagerie',
            self::University => 'Faculté / Institut de formation',
            self::ProfessionalBody => 'Ordre professionnel',
            self::Association => 'Association / Société savante',
            self::PharmaCompany => 'Industrie pharmaceutique',
            self::Wholesaler => 'Grossiste-répartiteur',
            self::PublicBody => 'Organisme public',
            self::Insurer => 'Assurance / Mutuelle',
        };
    }
}
