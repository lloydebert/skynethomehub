<?php

namespace App\Models;

use App\Enums\DashboardPreset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardLayout extends Model
{
    protected $fillable = ['device_id', 'preset', 'config'];

    protected function casts(): array
    {
        return [
            'preset' => DashboardPreset::class,
            'config' => 'array',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
