<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalSchedule extends Model
{
    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'employment_contract_id',
        'day_of_week',
        'start_time',
        'end_time',
        'break_start',
        'break_end',
        'is_day_off',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_day_off' => 'boolean',
        ];
    }

    /**
     * Contrato ao qual este horário pertence.
     */
    public function employmentContract(): BelongsTo
    {
        return $this->belongsTo(EmploymentContract::class);
    }
}
