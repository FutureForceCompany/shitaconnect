<?php

namespace App\Support;

use App\Enums\Profession;
use App\Models\User;

/**
 * How complete a member's profile is, and what is left to do.
 */
class ProfileCompletion
{
    /**
     * @return array{percent: int, steps: list<array{key: string, label: string, done: bool, weight: int}>, next: string|null}
     */
    public static function for(User $user): array
    {
        $steps = [
            ['key' => 'avatar', 'label' => 'Ajouter une photo de profil', 'done' => $user->avatar_path !== null, 'weight' => 20],
            ['key' => 'headline', 'label' => 'Rédiger un titre (fonction et lieu d’exercice)', 'done' => filled($user->headline), 'weight' => 15],
            ['key' => 'bio', 'label' => 'Écrire une présentation', 'done' => filled($user->bio), 'weight' => 15],
            ['key' => 'experience', 'label' => 'Ajouter une expérience', 'done' => $user->experiences()->exists(), 'weight' => 15],
            ['key' => 'education', 'label' => 'Ajouter une formation', 'done' => $user->educations()->exists(), 'weight' => 10],
            ['key' => 'skills', 'label' => 'Indiquer au moins 3 compétences', 'done' => $user->skills()->count() >= 3, 'weight' => 10],
            // Students have no specialty yet: the step is granted.
            ['key' => 'specialty', 'label' => 'Préciser votre spécialité', 'done' => filled($user->specialty) || $user->profession === Profession::Student, 'weight' => 5],
            ['key' => 'city', 'label' => 'Indiquer votre ville', 'done' => filled($user->city), 'weight' => 5],
            ['key' => 'cover', 'label' => 'Ajouter une photo de couverture', 'done' => $user->cover_path !== null, 'weight' => 5],
        ];

        $todo = array_values(array_filter($steps, fn (array $step): bool => ! $step['done']));

        return [
            'percent' => (int) array_sum(array_map(fn (array $step): int => $step['done'] ? $step['weight'] : 0, $steps)),
            'steps' => $steps,
            'next' => $todo[0]['label'] ?? null,
        ];
    }
}
