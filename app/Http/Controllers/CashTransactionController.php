<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashTransactionController extends Controller
{
    /**
     * Listar movimentações com filtros.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'cash_register_id' => [
                'nullable',
                'integer',
                'exists:cash_registers,id',
            ],
            'type' => [
                'nullable',
                Rule::in(['entry', 'exit', 'adjustment']),
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $transactions = CashTransaction::query()
            ->with([
                'cashRegister:id,status,opened_at,closed_at',
                'createdBy:id,name',
                'reversalOf:id,description,type,amount',
                'reversal:id,reversal_of_id,description,type,amount',
            ])
            ->when(
                isset($validated['cash_register_id']),
                fn ($query) => $query->where(
                    'cash_register_id',
                    $validated['cash_register_id']
                )
            )
            ->when(
                isset($validated['type']),
                fn ($query) => $query->where(
                    'type',
                    $validated['type']
                )
            )
            ->when(
                isset($validated['from']),
                fn ($query) => $query->whereDate(
                    'occurred_at',
                    '>=',
                    $validated['from']
                )
            )
            ->when(
                isset($validated['to']),
                fn ($query) => $query->whereDate(
                    'occurred_at',
                    '<=',
                    $validated['to']
                )
            )
            ->latest('occurred_at')
            ->paginate(15)
            ->withQueryString();

        return response()->json($transactions);
    }

    /**
     * Registrar movimentação.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'cash_register_id' => [
                'required',
                'integer',
                'exists:cash_registers,id',
            ],
            'type' => [
                'required',
                Rule::in(['entry', 'exit', 'adjustment']),
            ],
            'description' => [
                'required',
                'string',
                'max:150',
            ],
            'amount' => [
                'required',
                'numeric',
            ],
            'occurred_at' => [
                'nullable',
                'date',
            ],
            'notes' => [
                'nullable',
                'string',
                'required_if:type,adjustment',
            ],
        ]);

        $this->validateAmount(
            $validated['type'],
            $validated['amount']
        );

        return DB::transaction(function () use (
            $request,
            $validated
        ) {
            $cashRegister = CashRegister::query()
                ->lockForUpdate()
                ->findOrFail($validated['cash_register_id']);

            $this->ensureRegisterIsOpen($cashRegister);

            $transaction = $cashRegister->transactions()->create([
                'created_by' => $request->user()->id,
                'type' => $validated['type'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'occurred_at' => $validated['occurred_at'] ?? now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncExpectedBalance($cashRegister);

            $transaction->load([
                'cashRegister',
                'createdBy:id,name',
                'reversalOf',
                'reversal',
            ]);

            return response()->json([
                'message' => 'Movimentação registrada com sucesso.',
                'transaction' => $transaction,
            ], 201);
        });
    }

    /**
     * Consultar movimentação.
     */
    public function show(CashTransaction $cashTransaction)
    {
        $cashTransaction->load([
            'cashRegister:id,status,opening_balance,expected_balance',
            'createdBy:id,name',
            'reversalOf',
            'reversal',
        ]);

        return response()->json($cashTransaction);
    }

    /**
     * Substituir movimentação por meio de estorno e novo lançamento.
     */
    public function update(
        Request $request,
        CashTransaction $cashTransaction
    ) {
        $validated = $request->validate([
            'type' => [
                'required',
                Rule::in(['entry', 'exit', 'adjustment']),
            ],
            'description' => [
                'required',
                'string',
                'max:150',
            ],
            'amount' => [
                'required',
                'numeric',
            ],
            'occurred_at' => [
                'nullable',
                'date',
            ],
            'notes' => [
                'nullable',
                'string',
                'required_if:type,adjustment',
            ],
            'reason' => [
                'required',
                'string',
                'max:500',
            ],
        ]);

        $this->validateAmount(
            $validated['type'],
            $validated['amount']
        );

        return DB::transaction(function () use (
            $request,
            $cashTransaction,
            $validated
        ) {
            $original = CashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($cashTransaction->id);

            $cashRegister = CashRegister::query()
                ->lockForUpdate()
                ->findOrFail($original->cash_register_id);

            $this->ensureRegisterIsOpen($cashRegister);
            $this->ensureNotReversed($original);

            $this->createReversal(
                $original,
                $cashRegister,
                $request->user()->id,
                $validated['reason']
            );

            $replacement = $cashRegister->transactions()->create([
                'created_by' => $request->user()->id,
                'type' => $validated['type'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'occurred_at' => $validated['occurred_at'] ?? now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncExpectedBalance($cashRegister);

            $replacement->load([
                'cashRegister',
                'createdBy:id,name',
                'reversalOf',
                'reversal',
            ]);

            return response()->json([
                'message' => 'Movimentação substituída com sucesso.',
                'transaction' => $replacement,
            ]);
        });
    }

    /**
     * Cancelar movimentação por estorno.
     */
    public function destroy(
        Request $request,
        CashTransaction $cashTransaction
    ) {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:500',
            ],
        ]);

        return DB::transaction(function () use (
            $request,
            $cashTransaction,
            $validated
        ) {
            $original = CashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($cashTransaction->id);

            $cashRegister = CashRegister::query()
                ->lockForUpdate()
                ->findOrFail($original->cash_register_id);

            $this->ensureRegisterIsOpen($cashRegister);
            $this->ensureNotReversed($original);

            $reversal = $this->createReversal(
                $original,
                $cashRegister,
                $request->user()->id,
                $validated['reason']
            );

            $this->syncExpectedBalance($cashRegister);

            $reversal->load([
                'createdBy:id,name',
                'reversalOf',
            ]);

            return response()->json([
                'message' => 'Movimentação estornada com sucesso.',
                'reversal' => $reversal,
            ]);
        });
    }

    /**
     * Validar valores.
     */
    private function validateAmount(string $type, $amount): void
    {
        $amount = (float) $amount;

        if ($type === 'adjustment' && $amount == 0) {
            throw ValidationException::withMessages([
                'amount' => 'O valor do ajuste não pode ser zero.',
            ]);
        }

        if ($type !== 'adjustment' && $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Entradas e saídas devem possuir valor positivo.',
            ]);
        }
    }

    /**
     * Verificar se o caixa está aberto.
     */
    private function ensureRegisterIsOpen(
        CashRegister $cashRegister
    ): void {
        if ($cashRegister->status !== 'open') {
            throw ValidationException::withMessages([
                'cash_register_id' => 'Não é possível movimentar um caixa fechado.',
            ]);
        }
    }

    /**
     * Impedir estorno duplicado ou estorno de um estorno.
     */
    private function ensureNotReversed(
        CashTransaction $transaction
    ): void {
        if ($transaction->reversal_of_id !== null) {
            throw ValidationException::withMessages([
                'transaction' => 'Não é permitido estornar um lançamento de estorno.',
            ]);
        }

        if ($transaction->reversal()->exists()) {
            throw ValidationException::withMessages([
                'transaction' => 'Esta movimentação já foi estornada.',
            ]);
        }
    }

    /**
     * Criar lançamento inverso.
     */
    private function createReversal(
        CashTransaction $original,
        CashRegister $cashRegister,
        int $userId,
        string $reason
    ): CashTransaction {
        $reversalType = match ($original->type) {
            'entry' => 'exit',
            'exit' => 'entry',
            'adjustment' => 'adjustment',
            default => throw ValidationException::withMessages([
                'type' => 'Tipo de movimentação inválido.',
            ]),
        };

        $reversalAmount = match ($original->type) {
            'entry', 'exit' => (float) $original->amount,
            'adjustment' => -(float) $original->amount,
        };

        return $cashRegister->transactions()->create([
            'reversal_of_id' => $original->id,
            'created_by' => $userId,
            'type' => $reversalType,
            'description' => 'Estorno da movimentação #' . $original->id,
            'amount' => $reversalAmount,
            'occurred_at' => now(),
            'notes' => 'Motivo do estorno: ' . $reason,
        ]);
    }

    /**
     * Recalcular saldo esperado.
     */
    private function syncExpectedBalance(
        CashRegister $cashRegister
    ): void {
        $balance = $cashRegister->transactions()
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN type = 'entry' THEN amount
                        WHEN type = 'exit' THEN -amount
                        WHEN type = 'adjustment' THEN amount
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $expectedBalance = (float) $cashRegister->opening_balance
            + (float) $balance;

        $cashRegister->update([
            'expected_balance' => round($expectedBalance, 2),
        ]);
    }
}
