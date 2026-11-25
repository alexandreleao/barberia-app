<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentService extends Model
{
    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'appointment_id',
        'service_id',
        'professional_id',
        'service_name',
        'unit_price',
        'duration_minutes',
        'quantity',
        'notes',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'quantity' => 'integer',
        ];
    }

    /**
     * Agendamento ao qual o serviço pertence.
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Serviço original do catálogo.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Profissional responsável pelo serviço.
     */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }
}
