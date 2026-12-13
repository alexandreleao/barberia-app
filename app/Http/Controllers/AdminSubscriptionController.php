<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminSubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Subscription::query()
            ->with([
                'barbershop:id,name,slug',
                'plan:id,name,slug,price_monthly,price_yearly',
            ]);

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($builder) use ($search) {
                $builder->whereHas('barbershop', function ($barbershops) use ($search) {
                    $barbershops->where('name', 'like', "%{$search}%");
                })->orWhereHas('plan', function ($plans) use ($search) {
                    $plans->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            100
        );

        return response()->json(
            $query->orderByDesc('created_at')->paginate($perPage)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barbershop_id' => [
                'required',
                'integer',
                'exists:barbershops,id',
            ],

            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],

            'status' => [
                'required',
                Rule::in([
                    'trialing',
                    'active',
                    'past_due',
                    'canceled',
                    'expired',
                ]),
            ],

            'billing_cycle' => [
                'required',
                Rule::in(['monthly', 'yearly']),
            ],

            'starts_at' => ['required', 'date'],

            'trial_ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'current_period_starts_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'current_period_ends_at' => [
                'nullable',
                'date',
                'after_or_equal:current_period_starts_at',
            ],

            'canceled_at' => ['nullable', 'date'],

            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $subscription = Subscription::create($validated);

        return response()->json([
            'message' => 'Assinatura cadastrada com sucesso.',
            'data' => $subscription->load([
                'barbershop:id,name,slug',
                'plan:id,name,slug,price_monthly,price_yearly',
            ]),
        ], 201);
    }

    public function show(Subscription $subscription): JsonResponse
    {
        return response()->json(
            $subscription->load([
                'barbershop:id,name,slug',
                'plan:id,name,slug,price_monthly,price_yearly',
            ])
        );
    }

    public function update(
        Request $request,
        Subscription $subscription
    ): JsonResponse {
        $validated = $request->validate([
            'barbershop_id' => [
                'required',
                'integer',
                'exists:barbershops,id',
            ],

            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],

            'status' => [
                'required',
                Rule::in([
                    'trialing',
                    'active',
                    'past_due',
                    'canceled',
                    'expired',
                ]),
            ],

            'billing_cycle' => [
                'required',
                Rule::in(['monthly', 'yearly']),
            ],

            'starts_at' => ['required', 'date'],

            'trial_ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'current_period_starts_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

            'current_period_ends_at' => [
                'nullable',
                'date',
                'after_or_equal:current_period_starts_at',
            ],

            'canceled_at' => ['nullable', 'date'],

            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $subscription->update($validated);

        return response()->json([
            'message' => 'Assinatura atualizada com sucesso.',
            'data' => $subscription->fresh()->load([
                'barbershop:id,name,slug',
                'plan:id,name,slug,price_monthly,price_yearly',
            ]),
        ]);
    }

    public function destroy(Subscription $subscription): JsonResponse
    {
        $subscription->delete();

        return response()->json([
            'message' => 'Registro de assinatura excluído.',
        ]);
    }
}
