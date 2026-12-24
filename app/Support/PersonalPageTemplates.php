<?php

namespace App\Support;

final class PersonalPageTemplates
{
    public const OPTIONS = [
        'visiting-card' => [
            'studio' => ['name' => 'Studio', 'description' => 'Soft gradients and an accent panel'],
            'midnight' => ['name' => 'Midnight', 'description' => 'A dark card with a mint accent'],
            'paper' => ['name' => 'Paper', 'description' => 'Warm paper tones and serif headings'],
        ],
        'wiki' => [
            'notebook' => ['name' => 'Notebook', 'description' => 'A clean list with violet accents'],
            'library' => ['name' => 'Library', 'description' => 'Cool blue cards with a roomy grid on web'],
            'focus' => ['name' => 'Focus', 'description' => 'A quiet, narrow reading layout'],
        ],
    ];
}
