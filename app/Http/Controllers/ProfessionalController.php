<?php

namespace App\Http\Controllers;

use App\Models\Professional;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfessionalController extends Controller
{
    /**
     * Listar e pesquisar profissionais.
     */
    public function index(Request $request)
    {
        $professionals = Professional::query()
            ->with('user:id,name,email')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('name')
            ->paginate(15);

        return response()->json($professionals);
    }

    /**
     * Cadastrar um novo profissional.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('professionals', 'user_id'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'bio' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $professional = Professional::create($validated);

        return response()->json([
            'message' => 'Profissional cadastrado com sucesso.',
            'data' => $professional->load('user:id,name,email'),
        ], 201);
    }

    /**
     * Consultar um profissional específico.
     */
    public function show(Professional $professional)
    {
        return response()->json([
            'data' => $professional->load('user:id,name,email'),
        ]);
    }

    /**
     * Atualizar os dados de um profissional.
     */
    public function update(Request $request, Professional $professional)
    {
        $validated = $request->validate([
            'user_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('professionals', 'user_id')
                    ->ignore($professional->id),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $professional->update($validated);

        return response()->json([
            'message' => 'Profissional atualizado com sucesso.',
            'data' => $professional->fresh()->load('user:id,name,email'),
        ]);
    }

    /**
     * Excluir logicamente um profissional.
     */
    public function destroy(Professional $professional)
    {
        $professional->delete();

        return response()->json([
            'message' => 'Profissional excluído com sucesso.',
        ]);
    }
}

