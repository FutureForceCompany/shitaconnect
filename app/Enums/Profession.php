<?php

namespace App\Enums;

enum Profession: string
{
    use HasOptions;

    case Doctor = 'doctor';
    case Dentist = 'dentist';
    case Pharmacist = 'pharmacist';
    case Biologist = 'biologist';
    case Nurse = 'nurse';
    case Midwife = 'midwife';
    case Physiotherapist = 'physiotherapist';
    case Optician = 'optician';
    case Psychologist = 'psychologist';
    case Dietitian = 'dietitian';
    case Technician = 'technician';
    case Manager = 'manager';
    case Student = 'student';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Doctor => 'Médecin',
            self::Dentist => 'Médecin dentiste',
            self::Pharmacist => 'Pharmacien',
            self::Biologist => 'Biologiste',
            self::Nurse => 'Infirmier',
            self::Midwife => 'Sage-femme',
            self::Physiotherapist => 'Kinésithérapeute',
            self::Optician => 'Opticien',
            self::Psychologist => 'Psychologue',
            self::Dietitian => 'Diététicien / Nutritionniste',
            self::Technician => 'Technicien de santé',
            self::Manager => 'Gestionnaire d’établissement de santé',
            self::Student => 'Étudiant en santé',
            self::Other => 'Autre professionnel de santé',
        };
    }
}
