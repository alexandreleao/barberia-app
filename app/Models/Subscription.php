<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'barbershop_id',
        'plan_id',
        'status',
        'billing_cycle',
        'starts_at',
        'trial_ends_at',
        'current_period_starts_at',
        'current_period_ends_at',
        'canceled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'barbershop_id' => 'integer',
            'plan_id' => 'integer',
            'starts_at' => 'date',
            'trial_ends_at' => 'date',
            'current_period_starts_at' => 'date',
            'current_period_ends_at' => 'date',
            'canceled_at' => 'date',
        ];
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
