<?php

namespace PolzaAi\SerpResearch\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use PolzaAi\SerpResearch\Domain\Enums\ResearchStatus;

/**
 * @property int $id
 * @property int $research_id
 * @property ResearchStatus $status
 * @property array|null $article
 * @property array|null $sub_queries
 * @property array|null $sources
 * @property string|null $error_message
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ResearchResultRecord extends Model
{
    protected $table = 'research_results';

    protected $fillable = [
        'research_id',
        'status',
        'article',
        'sub_queries',
        'sources',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => ResearchStatus::class,
            'sub_queries' => 'array',
            'sources' => 'array',
        ];
    }

    public function research(): BelongsTo
    {
        return $this->belongsTo(Research::class);
    }
}
