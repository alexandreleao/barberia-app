<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'created_by',
        'description',
        'category',
        'amount',
        'due_date',
        'paid_at',
        'payment_method',
        'status',
        'notes',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    /**
     * Usuário responsável pelo lançamento.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
