<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'id',
        'automatic_enabled',
        'volume',
        'duration',
        'timezone',
        'selected_sound',
    ];

    protected function casts(): array
    {
        return [
            'automatic_enabled' => 'boolean',
            'volume' => 'integer',
            'duration' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'automatic_enabled' => false,
                'volume' => 70,
                'duration' => 5,
                'timezone' => 'Asia/Jakarta',
            ],
        );
    }
}
