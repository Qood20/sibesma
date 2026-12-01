<?php

namespace App\Models;

use Database\Factories\BellScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BellSchedule extends Model
{
    /** @use HasFactory<BellScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'time',
        'days',
        'sound',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BellHistory::class);
    }
}
