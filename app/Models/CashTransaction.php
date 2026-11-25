<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CashTransaction extends Model
{
    protected $fillable = [
        'cash_register_id',
        'reversal_of_id',
        'created_by',
        'type',
        'description',
        'amount',
        'occurred_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Movimentação original que foi estornada.
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'reversal_of_id'
        );
    }

    /**
     * Estorno desta movimentação.
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(
            self::class,
            'reversal_of_id'
        );
    }
}
