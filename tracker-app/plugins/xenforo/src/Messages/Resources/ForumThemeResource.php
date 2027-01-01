<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Enums\TrooperTheme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One tracker theme for the forum add-on, which builds a matching XenForo style from it.
 *
 * @mixin array{theme: TrooperTheme, colors: array<string, string>, heading_font: ?string}
 */
final class ForumThemeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TrooperTheme $theme */
        $theme = $this->resource['theme'];

        return [
            'key' => $theme->value,
            'name' => $theme->label(),
            'colors' => $this->resource['colors'],
            'heading_font' => $this->resource['heading_font'],
            'is_default' => $theme === TrooperTheme::default(),
        ];
    }
}
