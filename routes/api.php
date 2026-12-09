<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AdminBarbershopController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAdministratorController;
use App\Http\Controllers\AdminPlanController;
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
Route::middleware(['auth:sanctum', 'super_admin'])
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

        Route::get(
            '/dashboard',
            [\App\Http\Controllers\AdminDashboardController::class, 'index']
        );
    });
