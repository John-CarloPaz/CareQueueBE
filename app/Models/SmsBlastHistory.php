<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsBlastHistory extends Model
{
    use HasFactory;

    protected $table = 'sms_blast_history';

    public $timestamps = false;

    protected $fillable = [
        'sender',
        'message',
        'recipient_count',
        'sent_count',
        'failed_count',
        'status',
        'scheduled_at',
        'sent_at',
    ];

    protected $casts = [
        'recipient_count' => 'integer',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];
}
