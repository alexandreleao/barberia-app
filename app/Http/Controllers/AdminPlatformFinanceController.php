<?php

namespace App\Http\Controllers;

use App\Models\PlatformFinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlatformFinanceController extends Controller
{
    public function summary()
    {
        $paid = PlatformFinancialTransaction::where('status', 'paid');

        $revenue = (clone $paid)->where('type', 'revenue')->sum('amount');
        $commission = (clone $paid)->where('type', 'commission')->sum('amount');
        $refunds = (clone $paid)->where('type', 'refund')->sum('amount');
        $expenses = (clone $paid)->where('type', 'expense')->sum('amount');

        $pending = PlatformFinancialTransaction::where('status', 'pending')
            ->sum('amount');

        return response()->json([
            'revenue' => (float) $revenue,
            'commissions' => (float) $commission,
            'refunds' => (float) $refunds,
            'expenses' => (float) $expenses,
            'net' => (float) ($revenue + $commission - $refunds - $expenses),
            'pending' => (float) $pending,
            'total_transactions' => PlatformFinancialTransaction::count(),
        ]);
    }

    public function index(Request $request)
    {
        $query = PlatformFinancialTransaction::with([
            'barbershop:id,name',
            'subscription:id,barbershop_id,plan_id,status',
        ]);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('barbershop', function ($shop) use ($search) {
                        $shop->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('occurred_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('occurred_at', '<=', $request->end_date);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json(
            $query->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate($perPage)
        );
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $transaction = PlatformFinancialTransaction::create($data);

        return response()->json([
            'message' => 'Lançamento financeiro criado com sucesso.',
            'transaction' => $transaction->load('barbershop', 'subscription'),
        ], 201);
    }

    public function show(PlatformFinancialTransaction $transaction)
    {
        return response()->json(
            $transaction->load('barbershop', 'subscription')
        );
    }

    public function update(
        Request $request,
        PlatformFinancialTransaction $transaction
    ) {
        $transaction->update($this->validatedData($request));

        return response()->json([
            'message' => 'Lançamento atualizado com sucesso.',
            'transaction' => $transaction->fresh()->load('barbershop', 'subscription'),
        ]);
    }

    public function destroy(PlatformFinancialTransaction $transaction)
    {
        $transaction->delete();

        return response()->json([
            'message' => 'Lançamento excluído com sucesso.',
        ]);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'subscription_id' => [
                'nullable',
                'integer',
                'exists:subscriptions,id',
            ],
            'barbershop_id' => [
                'nullable',
                'integer',
                'exists:barbershops,id',
            ],
            'type' => [
                'required',
                Rule::in(['revenue', 'commission', 'refund', 'expense']),
            ],
            'status' => [
                'required',
                Rule::in(['pending', 'paid', 'failed', 'canceled']),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['required', 'string', 'size:3'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:180'],
            'occurred_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }
}
