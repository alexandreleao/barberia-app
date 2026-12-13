<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AdminBarbershopController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAdministratorController;
use App\Http\Controllers\AdminPlanController;
use App\Http\Controllers\AdminSubscriptionController;
use App\Http\Controllers\AdminPlatformFinanceController;
use App\Http\Controllers\AdminSupportController;
use App\Http\Controllers\AdminPlatformSettingsController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmploymentContractController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfessionalController;
use App\Http\Controllers\ProfessionalScheduleController;
use App\Http\Controllers\ServiceController;

use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
    return response()->json(
        $request->user()->only([
            'id',
            'name',
            'email',
            'role',
            'platform_role',
        ])
    );
});

   
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index']);
    Route::get('/audit-logs/summary', [AdminAuditLogController::class, 'summary']);

Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::apiResource('customers', CustomerController::class);

    Route::apiResource('professionals', ProfessionalController::class);

    Route::apiResource('services', ServiceController::class);

    Route::apiResource('appointments', AppointmentController::class);

    Route::post(
        'appointments/{appointment}/confirm',
        [AppointmentController::class, 'confirm']
    );

    Route::post(
        'appointments/{appointment}/cancel',
        [AppointmentController::class, 'cancel']
    );

    Route::apiResource('expenses', ExpenseController::class);

    Route::apiResource('payments', PaymentController::class);

    Route::post(
        'payments/{payment}/cancel',
        [PaymentController::class, 'cancel']
    );

    Route::post(
        'payments/{payment}/refund',
        [PaymentController::class, 'refund']
    );

    Route::apiResource('cash-registers', CashRegisterController::class)
        ->except(['update', 'destroy']);

    Route::post(
        'cash-registers/{cashRegister}/close',
        [CashRegisterController::class, 'close']
    );

    Route::apiResource(
        'cash-transactions',
        CashTransactionController::class
    );

    Route::apiResource(
        'professional-schedules',
        ProfessionalScheduleController::class
    );

    Route::apiResource(
        'employment-contracts',
        EmploymentContractController::class
    );

    // Configurações da barbearia
    Route::get(
        'business-settings',
        [BusinessSettingsController::class, 'show']
    );

    Route::post(
        'business-settings',
        [BusinessSettingsController::class, 'store']
    );

    Route::patch(
        'business-settings',
        [BusinessSettingsController::class, 'update']
    );

});

// APIs administrativas da plataforma
Route::middleware(['auth:sanctum', 'super_admin', \App\Http\Middleware\AdminAuditMiddleware::class])
    ->prefix('admin')
    ->group(function () {
        Route::get('/user', function (Request $request) {
            return response()->json(
                $request->user()->only([
                    'id',
                    'name',
                    'email',
                    'platform_role',
                ])
            );
        });

        Route::apiResource(
            'barbershops',
            AdminBarbershopController::class
        );

        Route::apiResource(
            'users',
            AdminUserController::class
        )->only(['index', 'store', 'show', 'update']);

        Route::get(
            '/administrators',
            [AdminAdministratorController::class, 'index']
        );

        Route::post(
            '/administrators',
            [AdminAdministratorController::class, 'store']
        );

        Route::patch(
            '/administrators/{membership}',
            [AdminAdministratorController::class, 'update']
        );

        Route::apiResource('plans', AdminPlanController::class);

        Route::apiResource('subscriptions', AdminSubscriptionController::class);

        Route::get(
            '/finance/summary',
            [AdminPlatformFinanceController::class, 'summary']
        );

        Route::apiResource(
            'finance/transactions',
            AdminPlatformFinanceController::class
        );



        // Atendimento e suporte da plataforma
        Route::get('support/summary', [AdminSupportController::class, 'summary']);
        Route::get('support/tickets', [AdminSupportController::class, 'index']);
        Route::post('support/tickets', [AdminSupportController::class, 'store']);
        Route::get('support/tickets/{ticket}', [AdminSupportController::class, 'show']);
        Route::patch('support/tickets/{ticket}', [AdminSupportController::class, 'update']);
        Route::delete('support/tickets/{ticket}', [AdminSupportController::class, 'destroy']);
        Route::post('support/tickets/{ticket}/messages', [AdminSupportController::class, 'reply']);

        // Base de conhecimento para futura integração com IA
        Route::get('support/knowledge', [AdminSupportController::class, 'knowledgeIndex']);
        Route::post('support/knowledge', [AdminSupportController::class, 'knowledgeStore']);
        Route::patch('support/knowledge/{article}', [AdminSupportController::class, 'knowledgeUpdate']);
        Route::delete('support/knowledge/{article}', [AdminSupportController::class, 'knowledgeDestroy']);

        // Configurações reservadas para integrações futuras
        Route::get('support/settings', [AdminSupportController::class, 'settings']);
        Route::patch('support/settings', [AdminSupportController::class, 'updateSettings']);

        Route::get(
            'settings',
            [AdminPlatformSettingsController::class, 'show']
        );

        Route::put(
            'settings',
            [AdminPlatformSettingsController::class, 'update']
        );

        Route::get(
            '/dashboard',
            [\App\Http\Controllers\AdminDashboardController::class, 'index']
        );
    });
