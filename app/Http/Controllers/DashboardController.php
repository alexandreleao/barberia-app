<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\CashRegister;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Retornar os indicadores e próximos atendimentos do dashboard.
     */
    public function index()
    {
        $timezone = DB::table('business_settings')
            ->value('timezone') ?: config('app.timezone', 'UTC');

        // Define o dia comercial da barbearia.
        $startOfDay = Carbon::now($timezone)->startOfDay();
        $endOfDay = $startOfDay->copy()->endOfDay();

        // Converte os limites do dia para UTC para consultar o banco.
        $startUtc = $startOfDay->copy()->utc()->format('Y-m-d H:i:s');
        $endUtc = $endOfDay->copy()->utc()->format('Y-m-d H:i:s');

        $nowUtc = Carbon::now('UTC')->format('Y-m-d H:i:s');

        // Agendamentos do dia, desconsiderando os cancelados.
        $appointmentsToday = Appointment::query()
            ->whereBetween('start_at', [$startUtc, $endUtc])
            ->where('status', '!=', 'cancelled');

        $appointmentsCount = (clone $appointmentsToday)->count();

        $scheduledCount = (clone $appointmentsToday)
            ->where('status', 'scheduled')
            ->count();

        $confirmedCount = (clone $appointmentsToday)
            ->where('status', 'confirmed')
            ->count();

        // Somente pagamentos efetivamente recebidos.
        $revenueToday = Payment::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startUtc, $endUtc])
            ->sum('amount');

        // Caixa atualmente aberto.
        $cashRegister = CashRegister::query()
            ->where('status', 'open')
            ->latest('opened_at')
            ->first([
                'id',
                'opening_balance',
                'expected_balance',
                'opened_at',
                'status',
            ]);

        // Próximos cinco atendimentos ainda não cancelados.
        $upcomingAppointments = Appointment::query()
            ->with([
                'customer:id,name,phone',
                'professional:id,name,phone',
                'appointmentServices.service:id,name',
            ])
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->where('start_at', '>=', $nowUtc)
            ->orderBy('start_at')
            ->limit(5)
            ->get()
            ->map(function (Appointment $appointment) {
                return [
                    'id' => $appointment->id,
                    'start_at' => $appointment->start_at?->toIso8601String(),
                    'end_at' => $appointment->end_at?->toIso8601String(),
                    'status' => $appointment->status,
                    'customer' => $appointment->customer?->name,
                    'professional' => $appointment->professional?->name,
                    'services' => $appointment->appointmentServices
                        ->map(fn ($item) => $item->service?->name)
                        ->filter()
                        ->values(),
                ];
            });

        return response()->json([
            'date' => $startOfDay->toDateString(),
            'timezone' => $timezone,

            'metrics' => [
                'appointments_today' => $appointmentsCount,
                'scheduled_today' => $scheduledCount,
                'confirmed_today' => $confirmedCount,
                'revenue_today' => number_format(
                    (float) $revenueToday,
                    2,
                    '.',
                    ''
                ),
            ],

            'cash_register' => $cashRegister,

            'upcoming_appointments' => $upcomingAppointments,
        ]);
    }
}
