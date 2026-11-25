<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Professional extends Model
{
    use SoftDeletes;

    /**
     * Campos permitidos para preenchimento em massa.
     */
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'email',
        'bio',
        'is_active',
    ];

    /**
     * Conversão automática de tipos.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Usuário vinculado ao profissional.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Serviços que o profissional realiza.
     */
   public function services(): BelongsToMany
{
    return $this->belongsToMany(
        Service::class,
        'professional_services',
        'professional_id',
        'service_id'
    )->withTimestamps();
}

    /**
     * Contratos de trabalho do profissional.
     */
    public function employmentContracts(): HasMany
    {
        return $this->hasMany(EmploymentContract::class);
    }
}
