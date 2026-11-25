<?php

namespace App\Http\Controllers;

use App\Models\EmploymentContract;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmploymentContractController extends Controller
{
    /**
     * Listar contratos com filtros.
     */
    public function index(Request $request)
    {
        $contracts = EmploymentContract::query()
            ->with([
                'professional:id,name,phone,email',
                'professionalSchedules',
            ])
            ->when($request->filled('professional_id'), function ($query) use ($request) {
                $query->where(
                    'professional_id',
                    $request->professional_id
                );
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('contract_type'), function ($query) use ($request) {
                $query->where('contract_type', $request->contract_type);
            })
            ->orderByDesc('admission_date')
            ->paginate(15);

        return response()->json($contracts);
    }

    /**
     * Cadastrar contrato.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'professional_id' => [
                'required',
                'integer',
                Rule::exists('professionals', 'id')
                    ->whereNull('deleted_at'),
            ],

            'contract_type' => [
                'required',
                'string',
                'max:40',
            ],

            'admission_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'termination_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:admission_date',
            ],

            'weekly_hours' => [
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],

            'salary_type' => [
                'required',
                'string',
                'max:30',
            ],

            'salary_amount' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive', 'terminated']),
            ],

            'document_path' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $contract = EmploymentContract::create($validated);

        return response()->json([
            'message' => 'Contrato profissional cadastrado com sucesso.',
            'data' => $contract->load([
                'professional:id,name,phone,email',
                'professionalSchedules',
            ]),
        ], 201);
    }

    /**
     * Consultar contrato específico.
     */
    public function show(EmploymentContract $employmentContract)
    {
        return response()->json([
            'data' => $employmentContract->load([
                'professional:id,name,phone,email',
                'professionalSchedules',
            ]),
        ]);
    }

    /**
     * Atualizar contrato.
     */
    public function update(
        Request $request,
        EmploymentContract $employmentContract
    ) {
        $validated = $request->validate([
            'professional_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('professionals', 'id')
                    ->whereNull('deleted_at'),
            ],

            'contract_type' => [
                'sometimes',
                'required',
                'string',
                'max:40',
            ],

            'admission_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
            ],

            'termination_date' => [
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
            ],

            'weekly_hours' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'max:999.99',
            ],

            'salary_type' => [
                'sometimes',
                'required',
                'string',
                'max:30',
            ],

            'salary_amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive', 'terminated']),
            ],

            'document_path' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ]);

        $admissionDate = $validated['admission_date']
            ?? $employmentContract->admission_date->format('Y-m-d');

        $terminationDate = array_key_exists('termination_date', $validated)
            ? $validated['termination_date']
            : $employmentContract->termination_date?->format('Y-m-d');

        if (
            $terminationDate !== null
            && $terminationDate < $admissionDate
        ) {
            return response()->json([
                'message' => 'A data de encerramento não pode ser anterior à admissão.',
                'errors' => [
                    'termination_date' => [
                        'A data de encerramento não pode ser anterior à admissão.',
                    ],
                ],
            ], 422);
        }

        $employmentContract->update($validated);

        return response()->json([
            'message' => 'Contrato profissional atualizado com sucesso.',
            'data' => $employmentContract->fresh()->load([
                'professional:id,name,phone,email',
                'professionalSchedules',
            ]),
        ]);
    }

    /**
     * Excluir contrato.
     */
    public function destroy(EmploymentContract $employmentContract)
    {
        if ($employmentContract->professionalSchedules()->exists()) {
            return response()->json([
                'message' => 'Não é possível excluir um contrato que possui horários cadastrados.',
            ], 422);
        }

        try {
            $employmentContract->delete();
        } catch (\Illuminate\Database\QueryException $exception) {
            return response()->json([
                'message' => 'Não foi possível excluir este contrato porque existem registros vinculados.',
            ], 422);
        }

        return response()->json([
            'message' => 'Contrato profissional excluído com sucesso.',
        ]);
    }
}
