<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\TrooperTheme;

/**
 * Each tracker theme's colours and heading font, read from the theme blocks at the top of
 * resources/css/theme.css (the one place they're set), so the forum add-on can build matching
 * XenForo styles.
 */
final class ThemePalettes
{
    /**
     * The theme.css variables the forum uses, by the name the add-on knows them by.
     */
    private const VARIABLES = [
        'primary' => '--bs-primary',
        'primary_hover' => '--tt-primary-hover',
        'secondary' => '--bs-secondary',
        'success' => '--bs-success',
        'warning' => '--bs-warning',
        'danger' => '--bs-danger',
        'info' => '--bs-info',
        'body_bg' => '--bs-body-bg',
        'body_color' => '--bs-body-color',
        'border' => '--bs-border-color',
        'heading_color' => '--bs-heading-color',
        'input_bg' => '--bs-input-bg',
        'navbar_bg' => '--tt-navbar-bg',
        'content_bg' => '--tt-main-content-bg',
        'card_bg' => '--tt-card-bg',
        'card_cap_bg' => '--tt-card-cap-bg',
    ];

    /**
     * @return array<string, array{colors: array<string, string>, heading_font: ?string}> keyed by theme
     */
    public static function all(?string $css = null): array
    {
        $css ??= (string) file_get_contents(resource_path('css/theme.css'));
        $palettes = [];

        foreach (TrooperTheme::cases() as $theme)
        {
            $block = self::block($css, $theme->value);

            if ($block === null)
            {
                continue;
            }

            $colors = [];

            foreach (self::VARIABLES as $key => $variable)
            {
                $value = self::value($block, $variable);

                if ($value !== null && preg_match('/^#[0-9a-f]{3,8}$/i', $value))
                {
                    $colors[$key] = strtolower($value);
                }
            }

            $font = self::value($block, '--bs-headings-font-family');

            $palettes[$theme->value] = [
                'colors' => $colors,
                'heading_font' => $font === null ? null : trim(explode(',', $font)[0], " \"'"),
            ];
        }

        return $palettes;
    }

    private static function block(string $css, string $theme): ?string
    {
        $pattern = '/\.theme-'.preg_quote($theme, '/').'\s*\{([^}]*)\}/';

        return preg_match($pattern, $css, $match) ? $match[1] : null;
    }

    private static function value(string $block, string $variable): ?string
    {
        $pattern = '/(?:^|[\s;])'.preg_quote($variable, '/').'\s*:\s*([^;]+);/';

        return preg_match($pattern, $block, $match) ? trim($match[1]) : null;
    }
}
