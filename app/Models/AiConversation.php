<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'patient_id',
        'session_id',
        'created_at',
        'collected_symptoms',
        'confidence_score',
        'is_ready_for_triage',
        'last_triaged_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'collected_symptoms' => 'array',
        'confidence_score' => 'decimal:4',
        'is_ready_for_triage' => 'boolean',
        'last_triaged_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id');
    }
}
