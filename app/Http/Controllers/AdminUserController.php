<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    /**
     * Listar usuários comuns da plataforma.
     */
    public function index(Request $request)
    {
        $users = User::query()
            ->where('platform_role', 'user')
            ->withCount('barbershops')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->input('role'));
            })
            ->orderBy('name')
            ->paginate(15);

        return response()->json($users);
    }

    /**
     * Cadastrar usuário comum da plataforma.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->platform_role = 'user';
        $user->save();
        $user->refresh();

        return response()->json([
            'message' => 'Usuário cadastrado com sucesso.',
            'data' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'platform_role',
                'created_at',
            ]),
        ], 201);
    }

    /**
     * Consultar um usuário comum.
     */
    public function show(User $user)
    {
        $user = User::query()
            ->where('platform_role', 'user')
            ->with([
                'barbershops' => function ($query) {
                    $query->select(
                        'barbershops.id',
                        'barbershops.name',
                        'barbershops.slug',
                        'barbershops.status'
                    );
                },
            ])
            ->findOrFail($user->id);

        return response()->json([
            'data' => $user->only([
                'id',
                'name',
                'email',
                'role',
                'platform_role',
                'created_at',
                'updated_at',
            ]),
            'barbershops' => $user->barbershops,
        ]);
    }

    /**
     * Atualizar nome e e-mail de um usuário comum.
     */
    public function update(Request $request, User $user)
    {
        $user = User::query()
            ->where('platform_role', 'user')
            ->findOrFail($user->id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Usuário atualizado com sucesso.',
            'data' => $user->fresh()->only([
                'id',
                'name',
                'email',
                'role',
                'platform_role',
                'updated_at',
            ]),
        ]);
    }
}
