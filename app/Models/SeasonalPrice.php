<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeasonalPrice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }
}
