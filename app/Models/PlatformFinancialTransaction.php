<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformFinancialTransaction extends Model
{
    protected $fillable = [
        'subscription_id',
        'barbershop_id',
        'type',
        'status',
        'amount',
        'commission_rate',
        'currency',
        'payment_method',
        'reference',
        'description',
        'occurred_at',
        'due_at',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'occurred_at' => 'date',
            'due_at' => 'date',
            'paid_at' => 'date',
            'subscription_id' => 'integer',
            'barbershop_id' => 'integer',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }
}
