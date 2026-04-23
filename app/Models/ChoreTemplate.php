<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChoreTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'points', 'category',
        'cadence_type', 'cadence_config',
        'assignment_type', 'assignment_config',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'cadence_type' => CadenceType::class,
            'assignment_type' => AssignmentType::class,
            'cadence_config' => 'array',
            'assignment_config' => 'array',
            'active' => 'bool',
            'points' => 'integer',
        ];
    }

    public function chores()
    {
        return $this->hasMany(Chore::class);
    }
}
