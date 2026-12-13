<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $table = 'platform_settings';

    protected $fillable = [
        'platform_name',
        'description',
        'locale',
        'currency',
        'timezone',
        'registrations_enabled',
        'barbershop_approval_required',
        'maintenance_mode',
    ];

    protected function casts(): array
    {
        return [
            'registrations_enabled' => 'boolean',
            'barbershop_approval_required' => 'boolean',
            'maintenance_mode' => 'boolean',
        ];
    }
}
