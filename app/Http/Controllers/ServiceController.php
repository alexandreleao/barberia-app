<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    /**
     * Listar e pesquisar serviços.
     */
    public function index(Request $request)
    {
        $services = Service::query()
            ->with('professionals:id,name')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('name')
            ->paginate(15);

        return response()->json($services);
    }

    /**
     * Cadastrar um novo serviço.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'professional_ids' => ['sometimes', 'array'],
            'professional_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('professionals', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $professionalIds = $validated['professional_ids'] ?? [];

        unset($validated['professional_ids']);

        $service = Service::create($validated);

        if (array_key_exists('professional_ids', $request->all())) {
            $service->professionals()->sync($professionalIds);
        }

        return response()->json([
            'message' => 'Serviço cadastrado com sucesso.',
            'data' => $service->load('professionals:id,name'),
        ], 201);
    }

    /**
     * Consultar um serviço específico.
     */
    public function show(Service $service)
    {
        return response()->json([
            'data' => $service->load('professionals:id,name'),
        ]);
    }

    /**
     * Atualizar os dados de um serviço.
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'professional_ids' => ['sometimes', 'array'],
            'professional_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('professionals', 'id')
                    ->where('is_active', true),
            ],
        ]);

        if (array_key_exists('professional_ids', $validated)) {
            $service->professionals()->sync($validated['professional_ids']);
            unset($validated['professional_ids']);
        }

        $service->update($validated);

        return response()->json([
            'message' => 'Serviço atualizado com sucesso.',
            'data' => $service->fresh()->load('professionals:id,name'),
        ]);
    }

    /**
     * Excluir logicamente um serviço.
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return response()->json([
            'message' => 'Serviço excluído com sucesso.',
        ]);
    }
}

