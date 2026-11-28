<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MonthlyReport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function periodLabel(): string
    {
        return Carbon::create($this->year, $this->month, 1)->locale('id')->translatedFormat('F Y');
    }
}
