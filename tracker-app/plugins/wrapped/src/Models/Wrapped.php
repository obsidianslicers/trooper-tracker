<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Models;

use App\Models\Trooper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A trooper's recap of one year (GetTrooperWrappedStats), kept so it plays the same each time.
 *
 * @property int $id
 * @property int $trooper_id
 * @property int $year
 * @property array<string, mixed> $stats
 * @property Carbon $generated_at
 * @property Carbon|null $notified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Trooper $trooper
 */
class Wrapped extends Model
{
    public const ID = 'id';

    public const TROOPER_ID = 'trooper_id';

    public const YEAR = 'year';

    public const STATS = 'stats';

    public const GENERATED_AT = 'generated_at';

    public const NOTIFIED_AT = 'notified_at';

    protected $table = 'tt_trooper_wrapped';

    protected $fillable = [
        self::TROOPER_ID,
        self::YEAR,
        self::STATS,
        self::GENERATED_AT,
        self::NOTIFIED_AT,
    ];

    protected $casts = [
        self::YEAR => 'int',
        self::STATS => 'array',
        self::GENERATED_AT => 'datetime',
        self::NOTIFIED_AT => 'datetime',
    ];

    /**
     * @return BelongsTo<Trooper, $this>
     */
    public function trooper(): BelongsTo
    {
        return $this->belongsTo(Trooper::class);
    }
}
