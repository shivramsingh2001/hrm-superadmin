<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * Super Admin Panel API — /api/v1/super-admin/*
 * Bearer JWT signed with SUPER_ADMIN_JWT_SECRET (distinct from APP_KEY and any
 * tenant-HRM JWT). Parity with the Blade panel; the panel stays the fallback.
 * Gated by the same panel-role permissions as the panel (config/sa_rbac.php).
 */
Route::prefix('v1/super-admin')->group(function () {

    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);
    Route::get('health', [HealthController::class, 'check']);

    Route::middleware('api.jwt')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('dashboard', [DashboardController::class, 'index'])->middleware('api.sa_perm:dashboard,view');

        // Enquiries
        Route::get('enquiries', [EnquiryController::class, 'index'])->middleware('api.sa_perm:enquiries,view');
        Route::post('enquiries', [EnquiryController::class, 'store'])->middleware('api.sa_perm:enquiries,create');
        Route::get('enquiries/{inquiry}', [EnquiryController::class, 'show'])->middleware('api.sa_perm:enquiries,view');
        Route::patch('enquiries/{inquiry}/status', [EnquiryController::class, 'updateStatus'])->middleware('api.sa_perm:enquiries,edit');
        Route::post('enquiries/{inquiry}/payment', [EnquiryController::class, 'payment'])->middleware('api.sa_perm:billing,create');

        // Tenants
        Route::middleware('api.sa_perm:tenants,view')->group(function () {
            Route::get('tenants', [TenantController::class, 'index']);
            Route::get('tenants/{tenant}', [TenantController::class, 'show']);
            Route::get('tenants/{tenant}/features', [TenantController::class, 'features']);
        });
        Route::post('tenants/{tenant}/impersonate', [TenantController::class, 'impersonate'])->middleware('api.sa_perm:impersonation,create');
        Route::post('tenants', [TenantController::class, 'store'])->middleware('api.sa_perm:tenants,create');
        Route::middleware('api.sa_perm:tenants,edit')->group(function () {
            Route::put('tenants/{tenant}/features', [TenantController::class, 'updateFeatures']);
            Route::post('tenants/{tenant}/suspend', [TenantController::class, 'suspend']);
            Route::post('tenants/{tenant}/activate', [TenantController::class, 'activate']);
            Route::post('tenants/{tenant}/change-plan', [TenantController::class, 'changePlan']);
            Route::patch('tenants/{tenant}/limits', [TenantController::class, 'updateLimits']);
        });

        // Plans
        Route::get('plans', [PlanController::class, 'index'])->middleware('api.sa_perm:plans,view');
        Route::post('plans', [PlanController::class, 'store'])->middleware('api.sa_perm:plans,create');
        Route::put('plans/{plan}', [PlanController::class, 'update'])->middleware('api.sa_perm:plans,edit');
        Route::delete('plans/{plan}', [PlanController::class, 'destroy'])->middleware('api.sa_perm:plans,delete');

        // Tenant RBAC (a tenant's own roles — part of managing the tenant)
        Route::get('roles', [RoleController::class, 'index'])->middleware('api.sa_perm:tenants,view');
        Route::middleware('api.sa_perm:tenants,edit')->group(function () {
            Route::post('roles', [RoleController::class, 'store']);
            Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions']);
        });

        // Audit
        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('api.sa_perm:audit_logs,view');
    });
});
