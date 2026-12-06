<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A member's thumbs up or down on one answer, for staff to improve the FAQ. Stores no trooper.
 *
 * @property int $id
 * @property bool $is_helpful
 * @property string $question
 * @property string $answer
 * @property string $model
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AssistantFeedback extends Model
{
    public const ID = 'id';

    public const IS_HELPFUL = 'is_helpful';

    public const QUESTION = 'question';

    public const ANSWER = 'answer';

    public const MODEL = 'model';

    public const CREATED_AT = 'created_at';

    protected $table = 'tt_assistant_feedback';

    protected $guarded = [self::ID];

    protected $casts = [
        self::IS_HELPFUL => 'bool',
    ];
}
