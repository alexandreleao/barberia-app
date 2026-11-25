<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    protected $fillable = [
        'trade_name',
        'legal_name',
        'cnpj',
        'phone',
        'whatsapp',
        'email',
        'zip_code',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'logo_path',
        'timezone',
        'booking_interval_minutes',
    ];

    protected function casts(): array
    {
        return [
            'booking_interval_minutes' => 'integer',
        ];
    }
}
