<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    /**
     * Listar e filtrar despesas.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:50'],
            'status' => [
                'nullable',
                Rule::in(['pending', 'paid', 'cancelled']),
            ],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $expenses = Expense::query()
            ->with('createdBy:id,name')
            ->when(
                isset($validated['search']),
                fn ($query) => $query->where(
                    'description',
                    'like',
                    '%' . $validated['search'] . '%'
                )
            )
            ->when(
                isset($validated['category']),
                fn ($query) => $query->where(
                    'category',
                    $validated['category']
                )
            )
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where(
                    'status',
                    $validated['status']
                )
            )
            ->when(
                isset($validated['created_by']),
                fn ($query) => $query->where(
                    'created_by',
                    $validated['created_by']
                )
            )
            ->when(
                isset($validated['date']),
                fn ($query) => $query->whereDate(
                    'due_date',
                    $validated['date']
                )
            )
            ->when(
                isset($validated['from']),
                fn ($query) => $query->whereDate(
                    'due_date',
                    '>=',
                    $validated['from']
                )
            )
            ->when(
                isset($validated['to']),
                fn ($query) => $query->whereDate(
                    'due_date',
                    '<=',
                    $validated['to']
                )
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json($expenses);
    }

    /**
     * Cadastrar uma despesa.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'payment_method' => [
                'nullable',
                Rule::in(['cash', 'pix', 'credit_card', 'debit_card']),
            ],
            'status' => [
                'sometimes',
                Rule::in(['pending', 'paid']),
            ],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['created_by'] = $request->user()->id;

        $validated['status'] = $validated['status'] ?? 'pending';

        if ($validated['status'] === 'paid') {
            $validated['paid_at'] = $validated['paid_at']
                ?? now()->toDateString();
        } else {
            $validated['paid_at'] = null;
        }

        $expense = Expense::create($validated);

        $expense->load('createdBy:id,name');

        return response()->json([
            'message' => 'Despesa cadastrada com sucesso.',
            'expense' => $expense,
        ], 201);
    }

    /**
     * Consultar uma despesa específica.
     */
    public function show(Expense $expense)
    {
        $expense->load('createdBy:id,name');

        return response()->json($expense);
    }

    /**
     * Atualizar uma despesa.
     */
    public function update(Request $request, Expense $expense)
    {
        if ($expense->status === 'cancelled') {
            return response()->json([
                'message' => 'Não é possível atualizar uma despesa cancelada.',
            ], 422);
        }

        $validated = $request->validate([
            'description' => ['sometimes', 'required', 'string', 'max:150'],
            'category' => ['sometimes', 'required', 'string', 'max:50'],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'paid_at' => ['sometimes', 'nullable', 'date'],
            'payment_method' => [
                'sometimes',
                'nullable',
                Rule::in(['cash', 'pix', 'credit_card', 'debit_card']),
            ],
            'status' => [
                'sometimes',
                Rule::in(['pending', 'paid']),
            ],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if (
            isset($validated['status'])
            && $validated['status'] === 'paid'
            && empty($validated['paid_at'])
            && empty($expense->paid_at)
        ) {
            $validated['paid_at'] = now()->toDateString();
        }

        if (
            isset($validated['status'])
            && $validated['status'] === 'pending'
        ) {
            $validated['paid_at'] = null;
        }

        $expense->update($validated);

        $expense->load('createdBy:id,name');

        return response()->json([
            'message' => 'Despesa atualizada com sucesso.',
            'expense' => $expense,
        ]);
    }

    /**
     * Cancelar uma despesa sem excluir seu histórico.
     */
    public function destroy(Expense $expense)
    {
        if ($expense->status === 'cancelled') {
            return response()->json([
                'message' => 'Esta despesa já está cancelada.',
            ], 422);
        }

        $expense->status = 'cancelled';
        $expense->save();

        $expense->load('createdBy:id,name');

        return response()->json([
            'message' => 'Despesa cancelada com sucesso.',
            'expense' => $expense,
        ]);
    }
}
