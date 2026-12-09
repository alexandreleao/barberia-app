<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        $plans = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($plans);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:plans,slug'],
            'description' => ['nullable', 'string'],

            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['nullable', 'numeric', 'min:0'],

            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],

            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_professionals' => ['nullable', 'integer', 'min:1'],
            'max_appointments_month' => ['nullable', 'integer', 'min:1'],

            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],

            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $plan = Plan::create($validated);

        return response()->json([
            'message' => 'Plano cadastrado com sucesso.',
            'plan' => $plan,
        ], 201);
    }

    public function show(Plan $plan): JsonResponse
    {
        return response()->json($plan);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('plans', 'slug')->ignore($plan->id),
            ],
            'description' => ['nullable', 'string'],

            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['nullable', 'numeric', 'min:0'],

            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],

            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_professionals' => ['nullable', 'integer', 'min:1'],
            'max_appointments_month' => ['nullable', 'integer', 'min:1'],

            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],

            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $plan->update($validated);

        return response()->json([
            'message' => 'Plano atualizado com sucesso.',
            'plan' => $plan->fresh(),
        ]);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $plan->delete();

        return response()->json([
            'message' => 'Plano excluído com sucesso.',
        ]);
    }
}
