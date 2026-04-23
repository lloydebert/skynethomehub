<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'cost_points', 'active'];

    protected function casts(): array
    {
        return [
            'cost_points' => 'integer',
            'active' => 'bool',
        ];
    }
}
