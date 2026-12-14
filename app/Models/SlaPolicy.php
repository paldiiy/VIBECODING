<?php

namespace App\Models;

use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    protected $fillable = ['priority', 'response_hours', 'resolution_hours'];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'response_hours' => 'integer',
            'resolution_hours' => 'integer',
        ];
    }
}
