<?php

namespace App\Models;

use App\Enums\LedgerReason;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointsLedgerEntry extends Model
{
    use HasFactory;

    protected $table = 'points_ledger';

    protected $fillable = [
        'user_id', 'delta', 'reason', 'reference_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'reason' => LedgerReason::class,
            'delta' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
