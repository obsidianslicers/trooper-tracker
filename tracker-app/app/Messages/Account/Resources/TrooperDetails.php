<?php

namespace App\Messages\Account\Resources;

use App\Enums\TrooperTheme;
use App\Messages\Account\Queries\GetCostumesWithPrefixes;
use App\Models\Trooper;
use App\Models\TrooperCostume;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Locale;

class TrooperDetails extends JsonResource
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            Trooper::LEGAL_NAME => $this->legal_name,
            Trooper::DISPLAY_NAME => $this->display_name,
            Trooper::PHONE => $this->phone,
            Trooper::THEME => $this->theme,
            Trooper::LOCALE => $this->locale,
            Trooper::DISPLAY_COSTUME_ID => $this->display_costume_id,
            Trooper::HOME_COUNTRY_CODE => $this->home_country_code,
            Trooper::HOME_POSTAL_CODE => $this->home_postal_code,
            'postal_code_countries' => $this->getPostalCodeCountries(),
            'display_costumes' => $this->getDisplayCostumes(),
            'theme_enums' => TrooperTheme::toValueLabels(),
            'locale_options' => $this->getLocaleOptions(),
        ];
    }

    /**
     * Empty when the site offers one language, so the page can hide the picker.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function getLocaleOptions(): array
    {
        $translations = app(TranslationService::class);
        $locales = $translations->locales();

        if (count($locales) < 2)
        {
            return [];
        }

        $site_language = $locales[$translations->siteLocale()];

        $options = [[
            'value' => '',
            'label' => __('common.Site default (:language)', ['language' => $site_language]),
        ]];

        foreach ($locales as $locale => $name)
        {
            $options[] = ['value' => $locale, 'label' => $name];
        }

        return $options;
    }

    /**
     * The countries a home postal code can be in, by name; empty when the garrison has none,
     * so the page can hide the field. With one country the page needs no picker.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function getPostalCodeCountries(): array
    {
        return collect(config('tracker.postal_code_countries'))
            ->map(fn (string $code): array => ['value' => $code, 'label' => $this->countryName($code)])
            ->values()
            ->all();
    }

    private function countryName(string $code): string
    {
        $name = class_exists(Locale::class)
            ? Locale::getDisplayRegion('-'.$code, app()->getLocale())
            : '';

        return $name !== '' && $name !== $code ? $name : $code;
    }

    private function getDisplayCostumes(): array
    {
        $organizations = $this->organizations()->get();

        $trooper_costumes = GetCostumesWithPrefixes::call(trooper: $this->resource);

        return $trooper_costumes
            ->map(function (TrooperCostume $tc) use ($organizations)
            {
                $organization_costume = $tc->organization_costume;
                $trooper_organization = $organizations->firstWhere('id', $organization_costume->organization_id);

                $identifier = ($organization_costume->prefix ?? '').($trooper_organization?->pivot?->identifier ?? '');
                $costume_name = $organization_costume->costume?->name ?? '';
                $organization_name = $organization_costume->organization?->name ?? '';

                $label = "$identifier — $costume_name ($organization_name)";

                return ['value' => $tc->id, 'label' => $label];
            })
            ->toArray();
    }
}
