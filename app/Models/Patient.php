<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'first_name',
        'last_name',
        'middle_name',
        'name_extension',
        'gender',
        'date_of_birth',
        'age',
        'religion',
        'landline',
        'mobile',
        'email',
    ];

    protected static function booted(): void
    {
        static::created(function (Patient $patient) {
            if (empty($patient->code)) {
                $patient->updateQuietly([
                    'code' => 'PAT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    protected $casts = [
        'date_of_birth' => 'date',
        'age' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    public function aiTriageEvents(): HasMany
    {
        return $this->hasMany(AiTriageEvent::class);
    }
}
