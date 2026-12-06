<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * What one trooper's questions cost on one day. Holds counts and tokens, never the questions.
 *
 * @property int $id
 * @property int $trooper_id
 * @property Carbon $usage_date
 * @property int $questions
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cache_read_tokens
 * @property int $cache_write_tokens
 * @property float $cost
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AssistantUsage extends Model
{
    public const ID = 'id';

    public const TROOPER_ID = 'trooper_id';

    public const USAGE_DATE = 'usage_date';

    public const QUESTIONS = 'questions';

    public const INPUT_TOKENS = 'input_tokens';

    public const OUTPUT_TOKENS = 'output_tokens';

    public const CACHE_READ_TOKENS = 'cache_read_tokens';

    public const CACHE_WRITE_TOKENS = 'cache_write_tokens';

    public const COST = 'cost';

    protected $table = 'tt_trooper_assistant_usage';

    protected $guarded = [self::ID];

    protected $casts = [
        self::USAGE_DATE => 'date',
        self::QUESTIONS => 'int',
        self::INPUT_TOKENS => 'int',
        self::OUTPUT_TOKENS => 'int',
        self::CACHE_READ_TOKENS => 'int',
        self::CACHE_WRITE_TOKENS => 'int',
        self::COST => 'float',
    ];
}
