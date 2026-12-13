<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminAdministratorController extends Controller
{
    /**
     * Listar proprietários e gerentes dos estabelecimentos.
     */
    public function index(Request $request)
    {
        $administrators = DB::table('barbershop_user')
            ->join('users', 'users.id', '=', 'barbershop_user.user_id')
            ->join(
                'barbershops',
                'barbershops.id',
                '=',
                'barbershop_user.barbershop_id'
            )
            ->whereIn('barbershop_user.role', ['owner', 'manager'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('barbershops.name', 'like', "%{$search}%");
                });
            })
            ->select([
                'barbershop_user.id as membership_id',
                'barbershop_user.user_id',
                'barbershop_user.barbershop_id',
                'barbershop_user.role',
                'barbershop_user.is_active',
                'barbershop_user.created_at',
                'users.name',
                'users.email',
                'barbershops.name as barbershop_name',
            ])
            ->orderBy('users.name')
            ->paginate(15);

        return response()->json($administrators);
    }

    /**
     * Criar conta de proprietário/gerente e vinculá-la ao estabelecimento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'barbershop_id' => [
                'required',
                'integer',
                'exists:barbershops,id',
            ],
            'role' => [
                'required',
                Rule::in(['owner', 'manager']),
            ],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'platform_role' => 'user',
            ]);

            $barbershop = Barbershop::findOrFail(
                $validated['barbershop_id']
            );

            $barbershop->users()->attach($user->id, [
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            return [
                'user' => $user,
                'barbershop' => $barbershop,
            ];
        });

        return response()->json([
            'message' => 'Administrador cadastrado e vinculado com sucesso.',
            'data' => [
                'user_id' => $result['user']->id,
                'name' => $result['user']->name,
                'email' => $result['user']->email,
                'barbershop_id' => $result['barbershop']->id,
                'barbershop_name' => $result['barbershop']->name,
                'role' => $validated['role'],
                'is_active' => true,
            ],
        ], 201);
    }

    /**
     * Atualizar papel ou situação do vínculo.
     */
    public function update(Request $request, int $membership)
    {
        $validated = $request->validate([
            'role' => [
                'sometimes',
                'required',
                Rule::in(['owner', 'manager']),
            ],
            'is_active' => [
                'sometimes',
                'required',
                'boolean',
            ],
        ]);

        $query = DB::table('barbershop_user')
            ->where('id', $membership)
            ->whereIn('role', ['owner', 'manager']);

        if (!$query->exists()) {
            return response()->json([
                'message' => 'Administrador não encontrado.',
            ], 404);
        }

        $query->update([
            ...$validated,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Administrador atualizado com sucesso.',
        ]);
    }
}
