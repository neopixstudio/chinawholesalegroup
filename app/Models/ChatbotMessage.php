<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One question to the storefront chat assistant and its answer, kept so the shop can see what visitors ask.
 * Written by App\Support\Chatbot\ChatLog. No IP address, account or image is stored.
 */
class ChatbotMessage extends Model
{
    /** Being answered; a row that stays like this was cut off (server stopped, time limit) */
    public const PENDING = 'pending';

    public const ANSWERED = 'answered';

    /** Failed after part of the answer was sent; `answer` holds that part, the visitor saw the busy text */
    public const INTERRUPTED = 'interrupted';

    /** Every model failed; the visitor saw the busy text */
    public const FAILED = 'failed';

    /** The site's daily message cap was reached; no model was asked */
    public const DAILY_LIMIT = 'daily_limit';

    public const STATUSES = [
        self::ANSWERED => 'Answered',
        self::INTERRUPTED => 'Broke off',
        self::FAILED => 'Failed',
        self::DAILY_LIMIT => 'Daily limit reached',
        self::PENDING => 'Not finished',
    ];

    /** Whose chat it was. The retail shop app (chinashoppingretail) writes its own messages to this table. */
    public const SHOPS = ['wholesale' => 'Wholesale shop', 'retail' => 'Retail shop'];

    protected $guarded = ['id'];

    protected $casts = [
        'has_image' => 'boolean',
        'tools' => 'array',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'duration_ms' => 'integer',
    ];
}
