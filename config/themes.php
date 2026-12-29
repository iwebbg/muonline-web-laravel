<?php

return [
    'default' => 'muonline',
    'path' => resource_path('views/themes'),
    'labels' => [
        'muonline' => 'MuOnline Core',
        'aether' => 'Aether Frost & Ember',
        'devias' => 'Devias First Light',
        'noria' => 'Noria Emerald Legion',
        'noria-blue' => 'Noria Sapphire Legion',
        'noria-red' => 'Noria Crimson Legion',
        'noria-orange' => 'Noria Amber Legion',
    ],
    /*
     * Variant themes reuse every view of their parent theme and fall back to the
     * default theme after it. The Noria colour variants only add a stylesheet.
     */
    'parents' => [
        'noria-blue' => 'noria',
        'noria-red' => 'noria',
        'noria-orange' => 'noria',
    ],
];
