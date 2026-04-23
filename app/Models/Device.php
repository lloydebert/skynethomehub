<?php

namespace App\Models;

use App\Enums\DeviceKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'kind',
        'owner_user_id',
        'registered_by_user_id',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DeviceKind::class,
            'last_seen_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function layout(): HasOne
    {
        return $this->hasOne(DashboardLayout::class);
    }
}
