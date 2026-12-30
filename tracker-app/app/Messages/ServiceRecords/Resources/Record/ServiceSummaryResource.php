<?php

declare(strict_types=1);

namespace App\Messages\ServiceRecords\Resources\Record;

use App\Enums\AchievementRibbon;
use App\Models\Organization;
use App\Models\Trooper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The service record's left column (service-records/components/record/ServiceSummary): the
 * totals, troops per club, funds, donations, ribbons and other milestones. Numbers come formatted.
 *
 * @property Trooper $resource
 */
class ServiceSummaryResource extends JsonResource
{
    /**
     * @param  array<string, mixed>  $summary  GetTrooperServiceRecord's service_summary
     * @param  Collection<int, Organization&object{troop_count: int}>  $club_troop_counts
     */
    public function __construct(
        Trooper $trooper,
        private readonly array $summary,
        private readonly Collection $club_troop_counts,
        private readonly bool $is_active_donor,
    ) {
        parent::__construct($trooper);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->summary;

        return [
            'total_shifts' => $this->number($summary['total_shifts']),
            'total_hours' => $this->number($summary['total_hours']),
            'theme' => $this->resource->theme->label(),
            'clubs' => $this->club_troop_counts
                ->map(fn (Organization $club): array => [
                    Organization::NAME => $club->name,
                    'troops' => $this->number($club->troop_count),
                ])
                ->values()
                ->all(),
            'rank' => $summary['rank'],
            'direct_funds' => $this->funds($summary['direct_funds']),
            'indirect_funds' => $this->funds($summary['indirect_funds']),
            'total_donated' => ($summary['total_donated'] ?? 0) > 0
                ? '$'.format_number($summary['total_donated'], 2)
                : null,
            'donation_months' => ($summary['donation_months'] ?? 0) > 0 ? (int) $summary['donation_months'] : null,
            'ribbon_racks' => $this->ribbonRacks($summary['milestones']),
            'milestones' => collect($summary['milestones'])
                ->filter(fn (array $milestone): bool => $milestone['type']->ribbonCount() === null)
                ->map(fn (array $milestone): array => [
                    'description' => $milestone['description'],
                    'icon' => $milestone['icon'],
                ])
                ->values()
                ->all(),
            'donor_image_url' => $this->is_active_donor ? config('tracker.donor.image_url') : null,
            'donor_url' => config('tracker.donor.url') ?: null,
        ];
    }

    /**
     * The ribbon milestones as racks: one per club for troops, each from the first troop up,
     * then one for months of support and one for amount donated.
     *
     * @param  array<int, array<string, mixed>>  $milestones
     * @return array<int, array<string, mixed>>
     */
    private function ribbonRacks(array $milestones): array
    {
        return collect($milestones)
            ->filter(fn (array $milestone): bool => $milestone['type']->ribbonCount() !== null)
            ->groupBy(fn (array $milestone): string => $milestone['ribbon']->value.'|'.($milestone['club_id'] ?? 0))
            ->sortBy(fn (Collection $earned): int => match ($earned->first()['ribbon'])
            {
                AchievementRibbon::SUPPORTER => 1,
                AchievementRibbon::DONOR => 2,
                default => 0,
            })
            ->map(fn (Collection $earned): array => $this->ribbonRack($earned))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $earned
     * @return array<string, mixed>
     */
    private function ribbonRack(Collection $earned): array
    {
        $ribbon = $earned->first()['ribbon'];

        return [
            'club' => $ribbon->rackName() ?? $earned->first()['club'] ?? __('achievements.All clubs'),
            'ribbon' => $ribbon->value,
            'awards' => $earned
                ->sortBy(fn (array $milestone): int => $milestone['type']->ribbonCount())
                ->map(fn (array $milestone): array => [
                    'count' => $milestone['type']->ribbonCount(),
                    'milestone' => $milestone['type']->milestoneLabel(),
                    'title' => $milestone['title'],
                ])
                ->values()
                ->all(),
        ];
    }

    private function number(mixed $value): string
    {
        return $value == 0 ? '-' : format_number($value);
    }

    private function funds(mixed $value): string
    {
        return $value == 0 ? '-' : '$'.format_funds($value);
    }
}
