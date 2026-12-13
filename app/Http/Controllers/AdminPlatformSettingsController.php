<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Illuminate\Http\Request;

class AdminPlatformSettingsController extends Controller
{
    public function show()
    {
        return response()->json(
            PlatformSetting::firstOrCreate(
                ['id' => 1],
                [
                    'platform_name' => 'Barberia App',
                    'description' => 'Marketplace de serviços',
                    'locale' => 'pt_BR',
                    'currency' => 'BRL',
                    'timezone' => 'America/Bahia',
                    'registrations_enabled' => true,
                    'barbershop_approval_required' => true,
                    'maintenance_mode' => false,
                ]
            )
        );
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'locale' => ['required', 'in:pt_BR'],
            'currency' => ['required', 'in:BRL'],
            'timezone' => ['required', 'timezone'],
            'registrations_enabled' => ['required', 'boolean'],
            'barbershop_approval_required' => ['required', 'boolean'],
            'maintenance_mode' => ['required', 'boolean'],
        ]);

        $settings = PlatformSetting::firstOrCreate(
            ['id' => 1],
            [
                'platform_name' => 'Barberia App',
                'description' => 'Marketplace de serviços',
                'locale' => 'pt_BR',
                'currency' => 'BRL',
                'timezone' => 'America/Bahia',
                'registrations_enabled' => true,
                'barbershop_approval_required' => true,
                'maintenance_mode' => false,
            ]
        );

        $settings->update($data);

        return response()->json([
            'message' => 'Configurações atualizadas com sucesso.',
            'settings' => $settings->fresh(),
        ]);
    }
}
