<?php

namespace App\Support;

/**
 * The 27 Egyptian governorates. The key is what we store in the database,
 * the label comes from lang/{locale}/governorates.php.
 */
class Governorates
{
    public const KEYS = [
        'cairo',
        'giza',
        'alexandria',
        'qalyubia',
        'port_said',
        'suez',
        'dakahlia',
        'sharqia',
        'gharbia',
        'monufia',
        'beheira',
        'kafr_el_sheikh',
        'damietta',
        'ismailia',
        'fayoum',
        'beni_suef',
        'minya',
        'assiut',
        'sohag',
        'qena',
        'luxor',
        'aswan',
        'red_sea',
        'new_valley',
        'matrouh',
        'north_sinai',
        'south_sinai',
    ];

    /**
     * key => translated name, for <select> options.
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::KEYS as $key) {
            $options[$key] = __("governorates.$key");
        }

        return $options;
    }

    public static function label(?string $key): string
    {
        return $key && in_array($key, self::KEYS, true) ? __("governorates.$key") : '';
    }
}
