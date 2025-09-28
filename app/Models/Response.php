<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Response extends Model
{
    protected $fillable = [
        'respondent_id',
        'question_id',
        'answer',
        'likert_value'
    ];

    protected $casts = [
        'likert_value' => 'integer',
    ];

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function getLikertTextAttribute()
    {
        if (!$this->likert_value) return null;

        $likertLabels = [
            1 => 'Sangat Tidak Setuju',
            2 => 'Tidak Setuju', 
            3 => 'Netral',
            4 => 'Setuju',
            5 => 'Sangat Setuju'
        ];

        return $likertLabels[$this->likert_value] ?? null;
    }
}
