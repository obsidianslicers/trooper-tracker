<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Models;

use App\Models\Trooper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A trooper's own forum choices, such as hiding their trooper card under forum posts.
 *
 * @property int $id
 * @property int $trooper_id
 * @property bool $is_card_hidden
 */
class TrooperForumSetting extends Model
{
    public const TROOPER_ID = 'trooper_id';

    public const IS_CARD_HIDDEN = 'is_card_hidden';

    protected $table = 'tt_trooper_xenforo_settings';

    protected $fillable = [self::TROOPER_ID, self::IS_CARD_HIDDEN];

    protected $casts = [
        self::TROOPER_ID => 'int',
        self::IS_CARD_HIDDEN => 'bool',
    ];

    public static function cardHidden(int $trooper_id): bool
    {
        return (bool) static::query()->where(self::TROOPER_ID, $trooper_id)->value(self::IS_CARD_HIDDEN);
    }

    /**
     * @param  array<int, int>  $trooper_ids
     * @return array<int, int>
     */
    public static function hiddenCardTrooperIds(array $trooper_ids): array
    {
        return static::query()
            ->whereIn(self::TROOPER_ID, $trooper_ids)
            ->where(self::IS_CARD_HIDDEN, true)
            ->pluck(self::TROOPER_ID)
            ->all();
    }

    public function trooper(): BelongsTo
    {
        return $this->belongsTo(Trooper::class);
    }
}
