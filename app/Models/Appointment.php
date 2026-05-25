<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'patient_id',
        'patient_type',
        'doctor_id',
        'appointment_date',
        'appointment_time',
        'status',
        'condition_notes',
        'note',
        'guardian_mobile',
        'guardian_email',
        'patient_snapshot',
        'doctor_snapshot',
    ];

    protected static function booted(): void
    {
        static::created(function (Appointment $appointment) {
            if (empty($appointment->code)) {
                $appointment->updateQuietly([
                    'code' => 'APT-' . str_pad($appointment->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    protected $casts = [
        'appointment_date' => 'date',
        'patient_snapshot' => 'array',
        'doctor_snapshot' => 'array',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }
}
