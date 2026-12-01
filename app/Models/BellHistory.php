<?php

namespace App\Models;

use Database\Factories\BellHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BellHistory extends Model
{
    /** @use HasFactory<BellHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'bell_schedule_id',
        'user_id',
        'operation',
        'sound',
        'scheduled_for',
        'status',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(BellSchedule::class, 'bell_schedule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
