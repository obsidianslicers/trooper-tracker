<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Models\Trooper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Trait containing local scopes for the Award model.
 */
trait HasAwardScopes
{
    /**
     * Scope a query to awards whose name contains the given search term.
     *
     * @param Builder $query The Eloquent query builder.
     * @param string $search_term The text to look for in the award name.
     * @return Builder<self>
     */
    public function scopeSearchFor(Builder $query, string $search_term): Builder
    {
        $term = '%' . trim($search_term, '%') . '%';

        return $query->where(self::NAME, 'like', $term);
    }

    /**
     * Scope a query to only include awards that can be managed by a given moderator.
     *
     * An award is moderated if its organization falls within the moderator's
     * assigned organizational hierarchy.
     *
     * @param Builder $query The Eloquent query builder.
     * @param Trooper $trooper The moderator to filter by.
     * @return Builder
     */
    public function scopeModeratedBy(Builder $query, Trooper $trooper): Builder
    {
        if ($trooper->is_administrator)
        {
            return $query;
        }

        return $query->whereExists(function ($sub) use ($trooper)
        {
            $sub->select(DB::raw(1))
                ->from('tt_trooper_assignments as ta_moderator')
                ->join('tt_organizations as org_moderator', 'ta_moderator.organization_id', '=', 'org_moderator.id')
                ->join('tt_organizations as org_notice', 'tt_awards.organization_id', '=', 'org_notice.id')
                ->where('ta_moderator.trooper_id', $trooper->id)
                ->where('ta_moderator.is_moderator', true)
                ->whereNull('ta_moderator.deleted_at')
                ->whereRaw('org_notice.node_path LIKE CONCAT(org_moderator.node_path, "%")');
        });
    }
}