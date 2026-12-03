<?php

namespace App\Enums;

enum ReportReason: string
{
    use HasOptions;

    case FakeProfile = 'fake_profile';
    case PatientPrivacy = 'patient_privacy';
    case Misinformation = 'misinformation';
    case Harassment = 'harassment';
    case Advertising = 'advertising';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FakeProfile => 'Faux profil ou usurpation de titre',
            self::PatientPrivacy => 'Atteinte au secret médical / données de patient',
            self::Misinformation => 'Information médicale fausse ou dangereuse',
            self::Harassment => 'Propos injurieux ou harcèlement',
            self::Advertising => 'Publicité ou démarchage',
            self::Other => 'Autre',
        };
    }
}
