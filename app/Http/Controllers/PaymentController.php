<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * Listar pagamentos com filtros.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'received_by' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(['paid', 'cancelled', 'refunded'])],
            'payment_method' => [
                'nullable',
                Rule::in(['cash', 'pix', 'credit_card', 'debit_card']),
            ],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $payments = Payment::query()
            ->with([
                'appointment:id,customer_id,professional_id,start_at,end_at,status',
                'appointment.customer:id,name,phone',
                'appointment.professional:id,name,phone',
                'receivedBy:id,name',
            ])
            ->when(
                isset($validated['appointment_id']),
                fn ($query) => $query->where(
                    'appointment_id',
                    $validated['appointment_id']
                )
            )
            ->when(
                isset($validated['received_by']),
                fn ($query) => $query->where(
                    'received_by',
                    $validated['received_by']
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
                isset($validated['payment_method']),
                fn ($query) => $query->where(
                    'payment_method',
                    $validated['payment_method']
                )
            )
            ->when(
                isset($validated['date']),
                fn ($query) => $query->whereDate(
                    'paid_at',
                    $validated['date']
                )
            )
            ->when(
                isset($validated['from']),
                fn ($query) => $query->whereDate(
                    'paid_at',
                    '>=',
                    $validated['from']
                )
            )
            ->when(
                isset($validated['to']),
                fn ($query) => $query->whereDate(
                    'paid_at',
                    '<=',
                    $validated['to']
                )
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json($payments);
    }

    /**
     * Registrar um novo pagamento.
     */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => [
                'required',
                'integer',
                'exists:appointments,id',
            ],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => [
                'required',
                Rule::in(['cash', 'pix', 'credit_card', 'debit_card']),
            ],
            'paid_at' => ['nullable', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $appointment = Appointment::findOrFail(
            $validated['appointment_id']
        );

        if ($appointment->status === 'cancelled') {
            return response()->json([
                'message' => 'Não é possível registrar pagamento para um agendamento cancelado.',
            ], 422);
        }

        $payment = Payment::create([
            ...$validated,
            'received_by' => $request->user()->id,
            'status' => 'paid',
            'paid_at' => $validated['paid_at'] ?? now(),
        ]);

        $payment->load([
            'appointment.customer',
            'appointment.professional',
            'receivedBy',
        ]);

        return response()->json([
            'message' => 'Pagamento registrado com sucesso.',
            'payment' => $payment,
        ], 201);
    }

    /**
     * Consultar um pagamento específico.
     */
    public function show(Payment $payment)
    {
        $payment->load([
            'appointment.customer',
            'appointment.professional',
            'receivedBy',
        ]);

        return response()->json($payment);
    }

    /**
     * Atualizar um pagamento ainda ativo.
     */
    public function update(Request $request, Payment $payment)
    {
        if ($payment->status !== 'paid') {
            return response()->json([
                'message' => 'Somente pagamentos ativos podem ser atualizados.',
            ], 422);
        }

        $validated = $request->validate([
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'payment_method' => [
                'sometimes',
                Rule::in(['cash', 'pix', 'credit_card', 'debit_card']),
            ],
            'paid_at' => ['sometimes', 'nullable', 'date'],
            'transaction_reference' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $payment->update($validated);

        $payment->load([
            'appointment.customer',
            'appointment.professional',
            'receivedBy',
        ]);

        return response()->json([
            'message' => 'Pagamento atualizado com sucesso.',
            'payment' => $payment,
        ]);
    }

    /**
     * Cancelar um pagamento.
     */
    public function cancel(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->changePaymentStatus(
            $payment,
            'cancelled',
            'Cancelamento',
            $validated['reason'] ?? null
        );
    }

    /**
     * Estornar um pagamento.
     */
    public function refund(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->changePaymentStatus(
            $payment,
            'refunded',
            'Estorno',
            $validated['reason'] ?? null
        );
    }

    /**
     * Exclusão lógica: cancela o pagamento sem apagar o histórico.
     */
    public function destroy(Payment $payment)
    {
        return $this->changePaymentStatus(
            $payment,
            'cancelled',
            'Cancelamento',
            null
        );
    }

    /**
     * Alterar a situação preservando o registro financeiro.
     */
    private function changePaymentStatus(
        Payment $payment,
        string $status,
        string $label,
        ?string $reason
    ) {
        if ($payment->status !== 'paid') {
            return response()->json([
                'message' => 'Somente pagamentos ativos podem ser cancelados ou estornados.',
            ], 422);
        }

        if ($reason !== null && trim($reason) !== '') {
            $entry = $label . ': ' . trim($reason);

            $payment->notes = filled($payment->notes)
                ? $payment->notes . PHP_EOL . $entry
                : $entry;
        }

        $payment->status = $status;
        $payment->save();

        $payment->load([
            'appointment.customer',
            'appointment.professional',
            'receivedBy',
        ]);

        return response()->json([
            'message' => $status === 'refunded'
                ? 'Pagamento estornado com sucesso.'
                : 'Pagamento cancelado com sucesso.',
            'payment' => $payment,
        ]);
    }
}
