<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chore extends Model
{
    use HasFactory;

    protected $fillable = [
        'chore_template_id', 'title', 'points',
        'assigned_user_id', 'due_at',
        'completed_at', 'completed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'points' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChoreTemplate::class, 'chore_template_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    public function isOverdue(): bool
    {
        return $this->completed_at === null && $this->due_at->isPast();
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
