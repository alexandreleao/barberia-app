<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmploymentContract extends Model
{
    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'professional_id',
        'contract_type',
        'admission_date',
        'termination_date',
        'weekly_hours',
        'salary_type',
        'salary_amount',
        'status',
        'document_path',
        'notes',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'admission_date' => 'date',
            'termination_date' => 'date',
            'weekly_hours' => 'decimal:2',
            'salary_amount' => 'decimal:2',
        ];
    }

    /**
     * Profissional vinculado ao contrato.
     */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    /**
     * Horários de trabalho definidos para o contrato.
     */
    public function professionalSchedules(): HasMany
    {
        return $this->hasMany(ProfessionalSchedule::class);
    }
}
