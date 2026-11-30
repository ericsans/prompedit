<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $prompt
 * @property string|null $size
 * @property string|null $quality
 * @property string|null $reference_image
 * @property string|null $generation_id
 * @property string|null $image_url
 * @property Carbon|null $image_url_expires_at
 * @property string $status
 * @property int $usage_input_text_tokens
 * @property int $usage_input_image_tokens
 * @property int $usage_output_tokens
 * @property int $usage_reasoning_tokens
 * @property int $usage_total_tokens
 * @property string $rate_input_text_tokens
 * @property string $rate_input_image_tokens
 * @property string $rate_output_tokens
 * @property string $rate_reasoning_tokens
 * @property string $rate_total
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable([
    'user_id',
    'prompt',
    'size',
    'quality',
    'reference_images',
    'generation_id',
    'image_url',
    'image_url_expires_at',
    'status',
    'usage_input_text_tokens',
    'usage_input_image_tokens',
    'usage_output_tokens',
    'usage_reasoning_tokens',
    'usage_total_tokens',
    'rate_input_text_tokens',
    'rate_input_image_tokens',
    'rate_output_tokens',
    'rate_reasoning_tokens',
    'rate_total',
    'completed_at',
])]
class Image extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reference_images' => 'array',
            'image_url_expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'usage_input_text_tokens' => 'integer',
            'usage_input_image_tokens' => 'integer',
            'usage_output_tokens' => 'integer',
            'usage_reasoning_tokens' => 'integer',
            'usage_total_tokens' => 'integer',
            'rate_input_text_tokens' => 'decimal:6',
            'rate_input_image_tokens' => 'decimal:6',
            'rate_output_tokens' => 'decimal:6',
            'rate_reasoning_tokens' => 'decimal:6',
            'rate_total' => 'decimal:6',
        ];
    }

    /**
     * Get the user that owns the image.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
