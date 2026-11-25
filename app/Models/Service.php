<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use SoftDeletes;

    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'name',
        'description',
        'price',
        'duration_minutes',
        'is_active',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Profissionais que realizam este serviço.
     */
    public function professionals(): BelongsToMany
{
    return $this->belongsToMany(
        Professional::class,
        'professional_services',
        'service_id',
        'professional_id'
    )->withTimestamps();
}

    /**
     * Serviços vinculados aos agendamentos.
     */
    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }
}
