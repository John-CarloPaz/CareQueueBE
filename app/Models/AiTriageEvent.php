<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTriageEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'patient_id',
        'conversation_id',
        'symptoms',
        'trigger_reason',
        'matched_specializations',
        'fallback_used',
        'predicted_specialization_id',
        'confidence',
        'recommended_doctor_ids',
        'created_at',
    ];

    protected $casts = [
        'symptoms' => 'array',
        'recommended_doctor_ids' => 'array',
        'matched_specializations' => 'array',
        'fallback_used' => 'boolean',
        'confidence' => 'decimal:4',
        'created_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }

    public function predictedSpecialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class, 'predicted_specialization_id');
    }
}
