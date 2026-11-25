<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProfessionalScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = ProfessionalSchedule::with([
            'employmentContract.professional',
        ]);

        if ($request->filled('employment_contract_id')) {
            $query->where(
                'employment_contract_id',
                $request->employment_contract_id
            );
        }

        if ($request->filled('professional_id')) {
            $query->whereHas('employmentContract', function ($q) use ($request) {
                $q->where('professional_id', $request->professional_id);
            });
        }

        return response()->json($query
            ->orderBy('day_of_week')
            ->get());
    }

    public function store(Request $request)
    {
        $data = $this->validateSchedule($request);

        if ($data['is_day_off']) {
            $data['start_time'] = null;
            $data['end_time'] = null;
            $data['break_start'] = null;
            $data['break_end'] = null;
        }

        $schedule = ProfessionalSchedule::create($data);

        return response()->json([
            'message' => 'Horário profissional cadastrado com sucesso.',
            'schedule' => $schedule->load(
                'employmentContract.professional'
            ),
        ], 201);
    }

    public function show(ProfessionalSchedule $professionalSchedule)
    {
        return response()->json(
            $professionalSchedule->load(
                'employmentContract.professional'
            )
        );
    }

    public function update(
        Request $request,
        ProfessionalSchedule $professionalSchedule
    ) {
        $data = $this->validateSchedule(
            $request,
            $professionalSchedule
        );

        $data['is_day_off'] = $data['is_day_off']
            ?? $professionalSchedule->is_day_off;

        if ($data['is_day_off']) {
            $data['start_time'] = null;
            $data['end_time'] = null;
            $data['break_start'] = null;
            $data['break_end'] = null;
        }

        $professionalSchedule->update($data);

        return response()->json([
            'message' => 'Horário profissional atualizado com sucesso.',
            'schedule' => $professionalSchedule->fresh()->load(
                'employmentContract.professional'
            ),
        ]);
    }

    public function destroy(ProfessionalSchedule $professionalSchedule)
    {
        $professionalSchedule->delete();

        return response()->json([
            'message' => 'Horário profissional excluído com sucesso.',
        ]);
    }

    private function validateSchedule(
        Request $request,
        ?ProfessionalSchedule $schedule = null
    ): array {
        $isCreating = $schedule === null;

        $rules = [
            'employment_contract_id' => [
                $isCreating ? 'required' : 'sometimes',
                'integer',
                'exists:employment_contracts,id',
            ],
            'day_of_week' => [
                $isCreating ? 'required' : 'sometimes',
                'integer',
                'between:0,6',
            ],
            'is_day_off' => [
                $isCreating ? 'required' : 'sometimes',
                'boolean',
            ],
            'start_time' => [
                'sometimes',
                'nullable',
                'date_format:H:i',
            ],
            'end_time' => [
                'sometimes',
                'nullable',
                'date_format:H:i',
            ],
            'break_start' => [
                'sometimes',
                'nullable',
                'date_format:H:i',
            ],
            'break_end' => [
                'sometimes',
                'nullable',
                'date_format:H:i',
            ],
        ];

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($validator) use ($request, $schedule) {
            $effective = array_merge(
                $schedule ? $schedule->getAttributes() : [],
                $request->all()
            );

            $isDayOff = filter_var(
                $effective['is_day_off'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            $contractId = $effective['employment_contract_id'] ?? null;
            $dayOfWeek = $effective['day_of_week'] ?? null;

            if ($contractId !== null && $dayOfWeek !== null) {
                $duplicate = ProfessionalSchedule::where(
                    'employment_contract_id',
                    $contractId
                )
                    ->where('day_of_week', $dayOfWeek)
                    ->when($schedule, function ($query) use ($schedule) {
                        $query->where('id', '!=', $schedule->id);
                    })
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add(
                        'day_of_week',
                        'Já existe um horário cadastrado para este dia neste contrato.'
                    );
                }
            }

            $start = $effective['start_time'] ?? null;
            $end = $effective['end_time'] ?? null;
            $breakStart = $effective['break_start'] ?? null;
            $breakEnd = $effective['break_end'] ?? null;

           if ($isDayOff) {
    foreach ([
        'start_time',
        'end_time',
        'break_start',
        'break_end',
    ] as $field) {
        if (
            $request->exists($field)
            && !empty($request->input($field))
        ) {
            $validator->errors()->add(
                $field,
                'Uma folga não pode possuir horários.'
            );
        }
    }

    return;
}

            if (empty($start)) {
                $validator->errors()->add(
                    'start_time',
                    'O horário de início é obrigatório em dias de trabalho.'
                );
            }

            if (empty($end)) {
                $validator->errors()->add(
                    'end_time',
                    'O horário de término é obrigatório em dias de trabalho.'
                );
            }

            if (!empty($start) && !empty($end)) {
                if (strtotime($end) <= strtotime($start)) {
                    $validator->errors()->add(
                        'end_time',
                        'O término do expediente deve ser posterior ao início.'
                    );
                }
            }

            if (
                empty($breakStart) !== empty($breakEnd)
            ) {
                $validator->errors()->add(
                    'break_start',
                    'Informe o início e o fim do intervalo juntos.'
                );
            }

            if (!empty($breakStart) && !empty($breakEnd)) {
                if (strtotime($breakEnd) <= strtotime($breakStart)) {
                    $validator->errors()->add(
                        'break_end',
                        'O fim do intervalo deve ser posterior ao início.'
                    );
                }

                if (
                    !empty($start)
                    && strtotime($breakStart) <= strtotime($start)
                ) {
                    $validator->errors()->add(
                        'break_start',
                        'O intervalo deve começar depois do início do expediente.'
                    );
                }

                if (
                    !empty($end)
                    && strtotime($breakEnd) >= strtotime($end)
                ) {
                    $validator->errors()->add(
                        'break_end',
                        'O intervalo deve terminar antes do fim do expediente.'
                    );
                }
            }
        });

        return $validator->validate();
    }
}
