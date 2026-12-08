<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminBarbershopController extends Controller
{
    /**
     * Listar e pesquisar barbearias da plataforma.
     */
    public function index(Request $request)
    {
        $barbershops = Barbershop::query()
            ->withCount('users')
            ->withCount([
                'users as active_users_count' => function ($query) {
                    $query->where('barbershop_user.is_active', true);
                },
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->orderBy('name')
            ->paginate(15);

        return response()->json($barbershops);
    }

    /**
     * Cadastrar uma nova barbearia.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'suspended', 'inactive']),
            ],
        ]);

        $baseSlug = Str::slug($validated['name']);

        if ($baseSlug === '') {
            $baseSlug = 'barbearia';
        }

        $slug = $baseSlug;
        $suffix = 1;

        while (Barbershop::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        $barbershop = Barbershop::create([
            ...$validated,
            'slug' => $slug,
        ]);

        return response()->json([
            'message' => 'Barbearia cadastrada com sucesso.',
            'data' => $barbershop,
        ], 201);
    }

    /**
     * Consultar uma barbearia específica.
     */
    public function show(Barbershop $barbershop)
    {
        return response()->json([
            'data' => $barbershop->loadCount('users')
                ->loadCount([
                    'users as active_users_count' => function ($query) {
                        $query->where('barbershop_user.is_active', true);
                    },
                ]),
        ]);
    }

    /**
     * Atualizar os dados de uma barbearia.
     */
    public function update(Request $request, Barbershop $barbershop)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'suspended', 'inactive']),
            ],
        ]);

        $barbershop->update($validated);

        return response()->json([
            'message' => 'Barbearia atualizada com sucesso.',
            'data' => $barbershop->fresh(),
        ]);
    }

    /**
     * Excluir uma barbearia sem usuários vinculados.
     */
    public function destroy(Barbershop $barbershop)
    {
        if ($barbershop->users()->exists()) {
            return response()->json([
                'message' => 'Esta barbearia possui usuários vinculados. Suspenda ou desative o estabelecimento em vez de excluí-lo.',
            ], 409);
        }

        $barbershop->delete();

        return response()->json([
            'message' => 'Barbearia excluída com sucesso.',
        ]);
    }
}
