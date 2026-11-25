<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /**
     * Listar e pesquisar agendamentos.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:30'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'professional_id' => ['nullable', 'integer', 'exists:professionals,id'],
        ]);

        $appointments = Appointment::query()
            ->with([
                'customer:id,name,phone',
                'professional:id,name,phone',
                'appointmentServices.service:id,name',
                'appointmentServices.professional:id,name',
            ])
            ->when(
                isset($validated['date']),
                fn ($query) => $query->whereDate('start_at', $validated['date'])
            )
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where('status', $validated['status'])
            )
            ->when(
                isset($validated['customer_id']),
                fn ($query) => $query->where('customer_id', $validated['customer_id'])
            )
            ->when(
                isset($validated['professional_id']),
                fn ($query) => $query->where('professional_id', $validated['professional_id'])
            )
            ->orderBy('start_at')
            ->paginate(15)
            ->withQueryString();

        return response()->json($appointments);
    }

    /**
     * Cadastrar agendamento com um ou mais serviços.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'professional_id' => ['required', 'integer', 'exists:professionals,id'],
            'start_at' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],

            'services' => ['required', 'array', 'min:1'],
            'services.*.service_id' => [
                'required',
                'integer',
                'distinct',
                'exists:services,id',
            ],
            'services.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'services.*.notes' => ['nullable', 'string'],
        ]);

        $appointment = DB::transaction(function () use ($validated) {
            $customer = Customer::query()
                ->where('is_active', true)
                ->find($validated['customer_id']);

            if (!$customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'O cliente não existe ou está inativo.',
                ]);
            }

            // O bloqueio ajuda a evitar dois cadastros simultâneos
            // para o mesmo profissional.
            $professional = Professional::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($validated['professional_id']);

            if (!$professional) {
                throw ValidationException::withMessages([
                    'professional_id' => 'O profissional não existe ou está inativo.',
                ]);
            }

            [$services, $duration] = $this->resolveServices(
                $validated['services'],
                $professional
            );

            $startAt = \Illuminate\Support\Carbon::parse($validated['start_at']);
            $endAt = $startAt->copy()->addMinutes($duration);

            $this->ensureNoConflict(
                $professional->id,
                $startAt,
                $endAt
            );

            $appointment = Appointment::create([
                'customer_id' => $customer->id,
                'professional_id' => $professional->id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => 'scheduled',
                'source' => $validated['source'] ?? 'reception',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($services as $serviceData) {
                $appointment->appointmentServices()->create($serviceData);
            }

            return $appointment;
        });

        return response()->json([
            'message' => 'Agendamento cadastrado com sucesso.',
            'appointment' => $this->loadAppointment($appointment),
        ], 201);
    }

    /**
     * Consultar os detalhes de um agendamento.
     */
    public function show(Appointment $appointment)
    {
        return response()->json([
            'appointment' => $this->loadAppointment($appointment),
        ]);
    }

    /**
     * Atualizar ou reagendar um agendamento.
     */
    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'professional_id' => ['sometimes', 'required', 'integer', 'exists:professionals,id'],
            'start_at' => ['sometimes', 'required', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],

            'services' => ['sometimes', 'required', 'array', 'min:1'],
            'services.*.service_id' => [
                'required',
                'integer',
                'distinct',
                'exists:services,id',
            ],
            'services.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'services.*.notes' => ['nullable', 'string'],
        ]);

        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages([
                'appointment' => 'Não é possível atualizar um agendamento cancelado.',
            ]);
        }

        $appointment = DB::transaction(function () use ($validated, $appointment) {
            $appointment = Appointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            $customerId = $validated['customer_id'] ?? $appointment->customer_id;
            $professionalId = $validated['professional_id'] ?? $appointment->professional_id;

            $customer = Customer::query()
                ->where('is_active', true)
                ->find($customerId);

            if (!$customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'O cliente não existe ou está inativo.',
                ]);
            }

            $professional = Professional::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($professionalId);

            if (!$professional) {
                throw ValidationException::withMessages([
                    'professional_id' => 'O profissional não existe ou está inativo.',
                ]);
            }

            $servicesWereChanged = array_key_exists('services', $validated);

            if ($servicesWereChanged) {
                [$services, $duration] = $this->resolveServices(
                    $validated['services'],
                    $professional
                );
            } else {
                $currentServices = $appointment->appointmentServices;

                if ($currentServices->isEmpty()) {
                    throw ValidationException::withMessages([
                        'services' => 'O agendamento não possui serviços cadastrados.',
                    ]);
                }

                $serviceIds = $currentServices
                    ->pluck('service_id')
                    ->unique()
                    ->values()
                    ->all();

                $this->ensureProfessionalProvidesServices(
                    $professional,
                    $serviceIds
                );

                $services = [];
                $duration = $currentServices->sum(
                    fn ($item) => $item->duration_minutes * $item->quantity
                );
            }

            $startAt = isset($validated['start_at'])
                ? \Illuminate\Support\Carbon::parse($validated['start_at'])
                : $appointment->start_at->copy();

            $endAt = $startAt->copy()->addMinutes($duration);

            $this->ensureNoConflict(
                $professional->id,
                $startAt,
                $endAt,
                $appointment->id
            );

            $appointment->update([
                'customer_id' => $customer->id,
                'professional_id' => $professional->id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'notes' => array_key_exists('notes', $validated)
                    ? $validated['notes']
                    : $appointment->notes,
            ]);

            if ($servicesWereChanged) {
                $appointment->appointmentServices()->delete();

                foreach ($services as $serviceData) {
                    $appointment->appointmentServices()->create($serviceData);
                }
            }

            return $appointment->fresh();
        });

        return response()->json([
            'message' => 'Agendamento atualizado com sucesso.',
            'appointment' => $this->loadAppointment($appointment),
        ]);
    }

    /**
     * Cancelar um agendamento.
     */
    public function destroy(Appointment $appointment)
    {
        $appointment = $this->cancelAppointment($appointment);

        return response()->json([
            'message' => 'Agendamento cancelado com sucesso.',
            'appointment' => $this->loadAppointment($appointment),
        ]);
    }

    /**
     * Confirmar um agendamento.
     */
    public function confirm(Appointment $appointment)
    {
        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages([
                'appointment' => 'Não é possível confirmar um agendamento cancelado.',
            ]);
        }

        if ($appointment->status !== 'confirmed') {
            $appointment->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Agendamento confirmado com sucesso.',
            'appointment' => $this->loadAppointment($appointment->fresh()),
        ]);
    }

    /**
     * Cancelar um agendamento informando o motivo.
     */
    public function cancel(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string'],
        ]);

        $appointment = $this->cancelAppointment(
            $appointment,
            $validated['cancellation_reason'] ?? null
        );

        return response()->json([
            'message' => 'Agendamento cancelado com sucesso.',
            'appointment' => $this->loadAppointment($appointment),
        ]);
    }

    /**
     * Cancelar e registrar o motivo, quando informado.
     */
    private function cancelAppointment(
        Appointment $appointment,
        ?string $reason = null
    ): Appointment {
        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages([
                'appointment' => 'Este agendamento já está cancelado.',
            ]);
        }

        $appointment->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        return $appointment->fresh();
    }

    /**
     * Validar os serviços e gerar os dados históricos do agendamento.
     */
    private function resolveServices(
        array $items,
        Professional $professional
    ): array {
        $serviceIds = collect($items)
            ->pluck('service_id')
            ->unique()
            ->values()
            ->all();

        $catalogServices = Service::query()
            ->where('is_active', true)
            ->whereIn('id', $serviceIds)
            ->get()
            ->keyBy('id');

        if ($catalogServices->count() !== count($serviceIds)) {
            throw ValidationException::withMessages([
                'services' => 'Um ou mais serviços não existem ou estão inativos.',
            ]);
        }

        $this->ensureProfessionalProvidesServices(
            $professional,
            $serviceIds
        );

        $services = [];
        $totalDuration = 0;

        foreach ($items as $item) {
            $service = $catalogServices->get($item['service_id']);
            $quantity = $item['quantity'] ?? 1;

            $services[] = [
                'service_id' => $service->id,
                'professional_id' => $professional->id,
                'service_name' => $service->name,
                'unit_price' => $service->price,
                'duration_minutes' => $service->duration_minutes,
                'quantity' => $quantity,
                'notes' => $item['notes'] ?? null,
            ];

            $totalDuration += $service->duration_minutes * $quantity;
        }

        return [$services, $totalDuration];
    }

    /**
     * Verificar se o profissional executa todos os serviços escolhidos.
     */
    private function ensureProfessionalProvidesServices(
        Professional $professional,
        array $serviceIds
    ): void {
        $providedIds = $professional->services()
            ->whereIn('services.id', $serviceIds)
            ->pluck('services.id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->all();

        $missingIds = array_diff($serviceIds, $providedIds);

        if (!empty($missingIds)) {
            throw ValidationException::withMessages([
                'services' => 'O profissional selecionado não está habilitado para todos os serviços escolhidos.',
            ]);
        }
    }

    /**
     * Impedir sobreposição de horários do mesmo profissional.
     */
    private function ensureNoConflict(
        int $professionalId,
        $startAt,
        $endAt,
        ?int $exceptAppointmentId = null
    ): void {
        $conflict = Appointment::query()
            ->where('professional_id', $professionalId)
            ->where('status', '!=', 'cancelled')
            ->whereNull('cancelled_at')
            ->where('start_at', '<', $endAt)
            ->where('end_at', '>', $startAt)
            ->when(
                $exceptAppointmentId,
                fn ($query) => $query->where('id', '!=', $exceptAppointmentId)
            )
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'start_at' => 'O profissional já possui um agendamento nesse intervalo de horário.',
            ]);
        }
    }

    /**
     * Carregar os relacionamentos exibidos nas respostas da API.
     */
    private function loadAppointment(Appointment $appointment): Appointment
    {
        return $appointment->load([
            'customer:id,name,phone',
            'professional:id,name,phone',
            'appointmentServices.service:id,name',
            'appointmentServices.professional:id,name',
        ]);
    }
}

