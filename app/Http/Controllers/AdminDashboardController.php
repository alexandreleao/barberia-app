<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Retorna os indicadores gerais da plataforma.
     */
    public function index()
    {
        $barbershopStatuses = DB::table('barbershops')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [
                $item->status ?? 'sem_status' => (int) $item->total,
            ]);

        $userRoles = DB::table('users')
            ->select('platform_role', DB::raw('COUNT(*) as total'))
            ->groupBy('platform_role')
            ->get()
            ->mapWithKeys(fn ($item) => [
                $item->platform_role ?? 'sem_funcao' => (int) $item->total,
            ]);

        $membershipRoles = DB::table('barbershop_user')
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->get()
            ->mapWithKeys(fn ($item) => [
                $item->role ?? 'sem_funcao' => (int) $item->total,
            ]);

        $barbershops = DB::table('barbershops')
            ->select([
                'id',
                'name',
                'slug',
                'status',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'barbershops' => [
                'total' => DB::table('barbershops')->count(),
                'active' => DB::table('barbershops')
                    ->where('status', 'active')
                    ->count(),
                'suspended' => DB::table('barbershops')
                    ->where('status', 'suspended')
                    ->count(),
                'by_status' => $barbershopStatuses,
                'recent' => $barbershops,
            ],

            'users' => [
                'total' => DB::table('users')->count(),
                'super_admins' => DB::table('users')
                    ->where('platform_role', 'super_admin')
                    ->count(),
                'common_users' => DB::table('users')
                    ->where('platform_role', 'user')
                    ->count(),
                'by_platform_role' => $userRoles,
            ],

            'memberships' => [
                'total' => DB::table('barbershop_user')->count(),
                'active' => DB::table('barbershop_user')
                    ->where('is_active', true)
                    ->count(),
                'inactive' => DB::table('barbershop_user')
                    ->where('is_active', false)
                    ->count(),
                'by_role' => $membershipRoles,
            ],
        ]);
    }
}
