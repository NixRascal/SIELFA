<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'questionnaire_id',
        'question_text',
        'question_type',
        'options',
        'order',
        'is_required',
        'category'
    ];

    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
    ];

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function getAverageRatingAttribute()
    {
        return $this->responses()
            ->whereNotNull('likert_value')
            ->avg('likert_value');
    }

    public function getLikertDistributionAttribute()
    {
        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = $this->responses()
                ->where('likert_value', $i)
                ->count();
        }
        return $distribution;
    }
}
