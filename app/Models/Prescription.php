<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'patient_id',
        'appointment_id',
        'doctor_id',
        'diagnosis',
        'medicines',
        'vital_signs',
        'allergy_notes',
        'follow_up_date',
        'notes',
        'status',
        'prescribed_date',
    ];

    protected $casts = [
        'medicines'     => 'array',
        'vital_signs'   => 'array',
        'prescribed_date' => 'date',
        'follow_up_date'  => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (self $prescription) {
            $prescription->updateQuietly(['code' => 'RX-' . str_pad($prescription->id, 6, '0', STR_PAD_LEFT)]);
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
