<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Barbershop extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'status',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'barbershop_user',
            'barbershop_id',
            'user_id'
        )
            ->withPivot([
                'role',
                'is_active',
            ])
            ->withTimestamps();
    }
}
