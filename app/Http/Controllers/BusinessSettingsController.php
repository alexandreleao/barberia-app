<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusinessSettingsController extends Controller
{
    /**
     * Consultar as configurações da barbearia.
     */
    public function show()
    {
        $settings = BusinessSetting::first();

        if (!$settings) {
            return response()->json([
                'message' => 'As configurações da barbearia ainda não foram cadastradas.',
            ], 404);
        }

        return response()->json([
            'data' => $settings,
        ]);
    }

    /**
     * Cadastrar as configurações iniciais.
     */
    public function store(Request $request)
    {
        if (BusinessSetting::exists()) {
            return response()->json([
                'message' => 'As configurações da barbearia já foram cadastradas. Utilize a atualização.',
            ], 422);
        }

        $validated = $request->validate([
            'trade_name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'cnpj' => [
                'nullable',
                'string',
                'max:18',
                Rule::unique('business_settings', 'cnpj'),
            ],

            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],

            'zip_code' => ['nullable', 'string', 'max:10'],
            'street' => ['nullable', 'string', 'max:150'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:100'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'size:2'],

            'logo_path' => ['nullable', 'string', 'max:255'],

            'timezone' => ['sometimes', 'required', 'timezone'],
            'booking_interval_minutes' => [
                'sometimes',
                'required',
                'integer',
                'min:5',
                'max:120',
            ],
        ]);

        $settings = BusinessSetting::create($validated);

        return response()->json([
            'message' => 'Configurações da barbearia cadastradas com sucesso.',
            'data' => $settings,
        ], 201);
    }

    /**
     * Atualizar as configurações da barbearia.
     */
    public function update(Request $request)
    {
        $settings = BusinessSetting::first();

        if (!$settings) {
            return response()->json([
                'message' => 'Cadastre as configurações da barbearia antes de atualizá-las.',
            ], 404);
        }

        $validated = $request->validate([
            'trade_name' => ['sometimes', 'required', 'string', 'max:150'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'cnpj' => [
                'sometimes',
                'nullable',
                'string',
                'max:18',
                Rule::unique('business_settings', 'cnpj')
                    ->ignore($settings->id),
            ],

            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],

            'zip_code' => ['sometimes', 'nullable', 'string', 'max:10'],
            'street' => ['sometimes', 'nullable', 'string', 'max:150'],
            'number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'complement' => ['sometimes', 'nullable', 'string', 'max:100'],
            'neighborhood' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state' => ['sometimes', 'nullable', 'string', 'size:2'],

            'logo_path' => ['sometimes', 'nullable', 'string', 'max:255'],

            'timezone' => ['sometimes', 'required', 'timezone'],
            'booking_interval_minutes' => [
                'sometimes',
                'required',
                'integer',
                'min:5',
                'max:120',
            ],
        ]);

        $settings->update($validated);

        return response()->json([
            'message' => 'Configurações da barbearia atualizadas com sucesso.',
            'data' => $settings->fresh(),
        ]);
    }
}
