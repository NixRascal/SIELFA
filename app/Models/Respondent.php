<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Respondent extends Model
{
    protected $fillable = [
        'questionnaire_id',
        'name',
        'npm',
        'email',
        'respondent_type',
        'faculty',
        'department',
        'session_token',
        'submitted_at'
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($respondent) {
            $respondent->session_token = Str::random(40);
        });
    }

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function getFormattedRespondentTypeAttribute()
    {
        return ucfirst($this->respondent_type);
    }
}
