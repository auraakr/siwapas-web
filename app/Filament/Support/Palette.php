<?php

namespace App\Filament\Support;

/**
 * The village colours of the public site (resources/css/app.css) as Filament shade lists
 * ("r, g, b"). The 300 to 500 forest shades are filled in between the ones the site defines.
 */
class Palette
{
    /** Forest green: #2f7a52 is 600, the button colour. */
    public const FOREST = [
        50 => '241, 246, 241',
        100 => '225, 237, 227',
        200 => '194, 219, 199',
        300 => '151, 193, 164',
        400 => '98, 160, 124',
        500 => '59, 133, 93',
        600 => '47, 122, 82',
        700 => '38, 97, 66',
        800 => '29, 77, 51',
        900 => '21, 59, 39',
        950 => '14, 42, 27',
    ];

    /** Green-tinted neutrals: 950, the main text colour, is the site's forest-950 instead of black. */
    public const INK = [
        50 => '248, 249, 247',
        100 => '241, 243, 240',
        200 => '227, 232, 227',
        300 => '207, 215, 208',
        400 => '139, 154, 143',
        500 => '90, 108, 96',
        600 => '71, 88, 77',
        700 => '54, 70, 60',
        800 => '34, 52, 42',
        900 => '21, 46, 32',
        950 => '14, 42, 27',
    ];

    /**
     * Badges and links use shade 600 on a very light tint; take the darker 700 for readable contrast.
     *
     * @param  array{50: string, 100: string, 200: string, 300: string, 400: string, 500: string, 600: string, 700: string, 800: string, 900: string, 950: string}  $shades
     * @return array{50: string, 100: string, 200: string, 300: string, 400: string, 500: string, 600: string, 700: string, 800: string, 900: string, 950: string}
     */
    public static function readable(array $shades): array
    {
        $shades[600] = $shades[700];

        return $shades;
    }

    /** Clay accent, used for warnings: #c4622d is 500 and the site's clay-dark #a54f21 is 600. */
    public const CLAY = [
        50 => '251, 243, 238',
        100 => '246, 227, 216',
        200 => '237, 197, 174',
        300 => '225, 160, 123',
        400 => '211, 127, 80',
        500 => '196, 98, 45',
        600 => '165, 79, 33',
        700 => '134, 64, 29',
        800 => '108, 53, 27',
        900 => '88, 45, 25',
        950 => '48, 22, 11',
    ];
}
