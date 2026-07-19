<?php

namespace PolzaAi\SerpResearch\Domain\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $keywords
 * @property string|null $offer
 * @property string|null $engine
 * @property int|null $sub_queries_count
 * @property int|null $results_per_sub_query
 * @property int|null $user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read ResearchResultRecord|null $result
 */
class Research extends Model
{
    use HasFactory;

    protected $table = 'researches';

    protected $fillable = [
        'title',
        'keywords',
        'offer',
        'engine',
        'sub_queries_count',
        'results_per_sub_query',
        'user_id',
    ];

    public function result(): HasOne
    {
        return $this->hasOne(ResearchResultRecord::class);
    }
}
