<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CashRegisterController extends Controller
{
    /**
     * Listar caixas com filtros.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                Rule::in(['open', 'closed']),
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $cashRegisters = CashRegister::query()
            ->with([
                'openedBy:id,name',
                'closedBy:id,name',
            ])
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where(
                    'status',
                    $validated['status']
                )
            )
            ->when(
                isset($validated['from']),
                fn ($query) => $query->whereDate(
                    'opened_at',
                    '>=',
                    $validated['from']
                )
            )
            ->when(
                isset($validated['to']),
                fn ($query) => $query->whereDate(
                    'opened_at',
                    '<=',
                    $validated['to']
                )
            )
            ->latest('opened_at')
            ->paginate(15)
            ->withQueryString();

        return response()->json($cashRegisters);
    }

    /**
     * Abrir um novo caixa.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'opening_balance' => [
                'required',
                'numeric',
                'min:0',
            ],
            'opening_notes' => [
                'nullable',
                'string',
            ],
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $alreadyOpen = CashRegister::query()
                ->where('status', 'open')
                ->lockForUpdate()
                ->exists();

            if ($alreadyOpen) {
                return response()->json([
                    'message' => 'Já existe um caixa aberto. Feche o caixa atual antes de abrir outro.',
                ], 422);
            }

            $cashRegister = CashRegister::create([
                'opened_by' => $request->user()->id,
                'opening_balance' => $validated['opening_balance'],
                'expected_balance' => $validated['opening_balance'],
                'opened_at' => now(),
                'status' => 'open',
                'opening_notes' => $validated['opening_notes'] ?? null,
            ]);

            $cashRegister->load([
                'openedBy:id,name',
                'closedBy:id,name',
            ]);

            return response()->json([
                'message' => 'Caixa aberto com sucesso.',
                'cash_register' => $cashRegister,
            ], 201);
        });
    }

    /**
     * Consultar um caixa específico.
     */
    public function show(CashRegister $cashRegister)
    {
        $cashRegister->load([
            'openedBy:id,name',
            'closedBy:id,name',
            'transactions.createdBy:id,name',
        ]);

        return response()->json($cashRegister);
    }

    /**
     * Fechar um caixa.
     */


public function close(Request $request, CashRegister $cashRegister)
{
    $validated = $request->validate([
        'counted_balance' => [
            'required',
            'numeric',
            'min:0',
        ],
        'closing_notes' => [
            'nullable',
            'string',
        ],
    ]);

    return DB::transaction(function () use (
        $request,
        $cashRegister,
        $validated
    ) {
        $cashRegister = CashRegister::query()
            ->lockForUpdate()
            ->findOrFail($cashRegister->id);

        if ($cashRegister->status !== 'open') {
            return response()->json([
                'message' => 'Este caixa já está fechado.',
            ], 422);
        }

        $transactions = $cashRegister->transactions()
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN type = 'entry' THEN amount
                            WHEN type = 'exit' THEN -amount
                            WHEN type = 'adjustment' THEN amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS balance
            ")
            ->value('balance');

        $expectedBalance = (float) $cashRegister->opening_balance
            + (float) $transactions;

        $countedBalance = (float) $validated['counted_balance'];

        $cashRegister->update([
            'closed_by' => $request->user()->id,
            'expected_balance' => round($expectedBalance, 2),
            'counted_balance' => round($countedBalance, 2),
            'difference' => round(
                $countedBalance - $expectedBalance,
                2
            ),
            'closed_at' => now(),
            'status' => 'closed',
            'closing_notes' => $validated['closing_notes'] ?? null,
        ]);

        $cashRegister->load([
            'openedBy:id,name',
            'closedBy:id,name',
            'transactions.createdBy:id,name',
        ]);

        return response()->json([
            'message' => 'Caixa fechado com sucesso.',
            'cash_register' => $cashRegister,
        ]);
    });
}

}
