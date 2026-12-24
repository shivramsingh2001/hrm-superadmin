<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\FeatureRegistryController;
use App\Http\Controllers\FeatureTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProvisioningController;
use App\Http\Controllers\SuperAdminRoleController;
use App\Http\Controllers\SuperAdminUserController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

// Public lead-capture form — no auth.
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1');

// Ops probe — no auth.
Route::get('/health', [\App\Http\Controllers\HealthController::class, 'check']);

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Second-factor step — reached after password auth, before the session is
// established. Guarded by the pending-id in the session.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/2fa/setup', [\App\Http\Controllers\Auth\TotpController::class, 'setup'])->name('totp.setup');
    Route::post('/2fa/setup', [\App\Http\Controllers\Auth\TotpController::class, 'enable'])->name('totp.enable');
    Route::get('/2fa', [\App\Http\Controllers\Auth\TotpController::class, 'verify'])->name('totp.verify');
    Route::post('/2fa', [\App\Http\Controllers\Auth\TotpController::class, 'check'])->name('totp.check');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Every page below is gated by the signed-in user's panel-role permission
    // (`sa_perm:{module},{action}`, modules in config/sa_rbac.php). The
    // Superadmin access tier passes everything. Without the Dashboard a user
    // is sent to the first page their role does have.
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('sa_perm:dashboard,view');
    Route::post('/dashboard/refresh', [DashboardController::class, 'refresh'])->name('dashboard.refresh')->middleware(['sa_perm:dashboard,view', 'throttle:6,1']);
    Route::get('/tenant-health', [\App\Http\Controllers\HealthController::class, 'index'])->name('health.index')->middleware('sa_perm:tenant_health,view');
    Route::get('/api-console', [\App\Http\Controllers\ApiConsoleController::class, 'index'])->name('api-console')->middleware('sa_perm:api_console,view');

    // Enquiries → payment
    Route::middleware('sa_perm:enquiries,view')->group(function () {
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/export', [EnquiryController::class, 'export'])->name('enquiries.export');
    });
    Route::middleware('sa_perm:enquiries,create')->group(function () {
        Route::get('/enquiries/create', [EnquiryController::class, 'create'])->name('enquiries.create');
        Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    });
    Route::get('/enquiries/{inquiry}', [EnquiryController::class, 'show'])->name('enquiries.show')->middleware('sa_perm:enquiries,view');
    Route::middleware('sa_perm:enquiries,edit')->group(function () {
        Route::post('/enquiries/{inquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
        Route::post('/enquiries/{inquiry}/note', [EnquiryController::class, 'addNote'])->name('enquiries.note');
        Route::post('/enquiries/{inquiry}/assign', [EnquiryController::class, 'assign'])->name('enquiries.assign');
    });
    Route::post('/enquiries/{inquiry}/payment', [EnquiryController::class, 'recordPayment'])
        ->middleware('sa_perm:billing,create')->name('enquiries.payment');

    // Tenant provisioning
    Route::middleware('sa_perm:tenants,create')->group(function () {
        Route::get('/tenants/create', [ProvisioningController::class, 'create'])->name('tenants.create');
        Route::post('/tenants', [ProvisioningController::class, 'store'])->name('tenants.store');
    });

    // Tenants
    Route::middleware('sa_perm:tenants,view')->group(function () {
        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/export', [TenantController::class, 'export'])->name('tenants.export');
        Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        // Internal notes — anyone who can see the tenant can note it.
        Route::post('/tenants/{tenant}/notes', [TenantController::class, 'addNote'])->name('tenants.notes.store');
        Route::delete('/tenants/{tenant}/notes/{note}', [TenantController::class, 'deleteNote'])->name('tenants.notes.destroy');
    });
    Route::middleware('sa_perm:tenants,edit')->group(function () {
        Route::post('/tenants/{tenant}/features', [TenantController::class, 'updateFeature'])->name('tenants.features');
        Route::get('/tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
        Route::put('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('/tenants/{tenant}/activate', [TenantController::class, 'activate'])->name('tenants.activate');
        Route::post('/tenants/{tenant}/change-plan', [TenantController::class, 'changePlan'])->name('tenants.change-plan');
        Route::post('/tenants/{tenant}/limits', [TenantController::class, 'updateLimits'])->name('tenants.limits');
        Route::post('/tenants/{tenant}/tracking', [TenantController::class, 'updateTracking'])->name('tenants.tracking');
        Route::post('/tenants/{tenant}/duration', [TenantController::class, 'setDuration'])->name('tenants.duration');
        Route::post('/tenants/{tenant}/modules', [TenantController::class, 'updateModules'])->name('tenants.modules');
        Route::post('/tenants/{tenant}/extend-trial', [TenantController::class, 'extendTrial'])->name('tenants.extend-trial');

        // Tenant RBAC (managing roles on a tenant's behalf)
        Route::post('/tenants/{tenant}/roles', [\App\Http\Controllers\RoleController::class, 'store'])->name('tenants.roles.store');
        Route::post('/tenants/{tenant}/roles/{role}/permissions', [\App\Http\Controllers\RoleController::class, 'updatePermissions'])->name('tenants.roles.permissions');
        Route::post('/tenants/{tenant}/roles/{role}/clone', [\App\Http\Controllers\RoleController::class, 'clone'])->name('tenants.roles.clone');
        Route::delete('/tenants/{tenant}/roles/{role}', [\App\Http\Controllers\RoleController::class, 'destroy'])->name('tenants.roles.destroy');
    });
    Route::middleware('sa_perm:tenants,delete')->group(function () {
        Route::post('/tenants/{tenant}/request-deletion', [TenantController::class, 'requestDeletion'])->name('tenants.request-deletion');
        Route::post('/tenants/{tenant}/cancel-deletion', [TenantController::class, 'cancelDeletion'])->name('tenants.cancel-deletion');
    });
    // Money on a tenant — payments, renew, trial-convert.
    Route::middleware('sa_perm:billing,create')->group(function () {
        Route::post('/tenants/{tenant}/payments', [TenantController::class, 'recordPayment'])->name('tenants.payments');
        Route::post('/tenants/{tenant}/renew', [TenantController::class, 'renew'])->name('tenants.renew');
        Route::post('/tenants/{tenant}/convert-trial', [TenantController::class, 'convertTrial'])->name('tenants.convert-trial');
    });

    // Subscription plans
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index')->middleware('sa_perm:plans,view');
    Route::middleware('sa_perm:plans,create')->group(function () {
        Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    });
    Route::middleware('sa_perm:plans,edit')->group(function () {
        Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::patch('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');
        Route::post('/plans/{plan}/revert/{version}', [PlanController::class, 'revert'])->name('plans.revert');
    });
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy')->middleware('sa_perm:plans,delete');

    // Feature registry
    Route::get('/feature-registry', [FeatureRegistryController::class, 'index'])->name('feature-registry.index')->middleware('sa_perm:feature_registry,view');
    Route::middleware('sa_perm:feature_registry,edit')->group(function () {
        Route::post('/feature-registry/reseed', [FeatureRegistryController::class, 'reseed'])->name('feature-registry.reseed');
        Route::post('/feature-registry/{key}', [FeatureRegistryController::class, 'update'])->name('feature-registry.update');
    });

    // Impersonation & support
    Route::middleware('sa_perm:impersonation,view')->group(function () {
        Route::get('/impersonation', [\App\Http\Controllers\ImpersonationController::class, 'index'])->name('impersonation.index');
        Route::post('/impersonation/{token}/end', [\App\Http\Controllers\ImpersonationController::class, 'end'])->name('impersonation.end');
    });
    Route::post('/tenants/{tenant}/impersonate', [\App\Http\Controllers\ImpersonationController::class, 'start'])
        ->middleware('sa_perm:impersonation,create')->name('tenants.impersonate');

    // Bulk feature-override templates
    Route::get('/feature-templates', [FeatureTemplateController::class, 'index'])->name('feature-templates.index')->middleware('sa_perm:feature_templates,view');
    Route::middleware('sa_perm:feature_templates,create')->group(function () {
        Route::get('/feature-templates/create', [FeatureTemplateController::class, 'create'])->name('feature-templates.create');
        Route::post('/feature-templates', [FeatureTemplateController::class, 'store'])->name('feature-templates.store');
    });
    Route::middleware('sa_perm:feature_templates,edit')->group(function () {
        Route::get('/feature-templates/{template}/apply', [FeatureTemplateController::class, 'applyForm'])->name('feature-templates.apply-form');
        Route::post('/feature-templates/{template}/apply', [FeatureTemplateController::class, 'apply'])->name('feature-templates.apply');
    });
    Route::delete('/feature-templates/{template}', [FeatureTemplateController::class, 'destroy'])->name('feature-templates.destroy')->middleware('sa_perm:feature_templates,delete');

    // Platform maintenance mode (HRM web + mobile API).
    Route::get('/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index')->middleware('sa_perm:maintenance,view');
    Route::middleware('sa_perm:maintenance,edit')->group(function () {
        Route::post('/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::post('/maintenance/disable', [\App\Http\Controllers\MaintenanceController::class, 'disable'])->name('maintenance.disable');
    });

    // Daily attendance summary email (HRM sends it; the panel owns the global / per-company switches).
    Route::middleware('sa_perm:daily_summary_email,view')->group(function () {
        Route::get('/daily-summary-email', [\App\Http\Controllers\DailySummaryEmailController::class, 'index'])->name('daily-summary-email.index');
        Route::get('/daily-summary-email/history', [\App\Http\Controllers\DailySummaryEmailController::class, 'history'])->name('daily-summary-email.history');
    });
    Route::middleware('sa_perm:daily_summary_email,edit')->group(function () {
        Route::post('/daily-summary-email/global', [\App\Http\Controllers\DailySummaryEmailController::class, 'toggleGlobal'])->name('daily-summary-email.global');
        Route::post('/daily-summary-email/tenants/{tenant}', [\App\Http\Controllers\DailySummaryEmailController::class, 'toggleCompany'])->name('daily-summary-email.company');
        Route::post('/daily-summary-email/tenants/{tenant}/time', [\App\Http\Controllers\DailySummaryEmailController::class, 'updateTime'])->name('daily-summary-email.time');
        Route::post('/daily-summary-email/time-all', [\App\Http\Controllers\DailySummaryEmailController::class, 'updateTimeForAll'])->name('daily-summary-email.time-all');
    });
    Route::post('/daily-summary-email/tenants/{tenant}/test', [\App\Http\Controllers\DailySummaryEmailController::class, 'sendTest'])
        ->middleware(['sa_perm:daily_summary_email,create', 'throttle:10,1'])->name('daily-summary-email.test');

    // Audit logs
    Route::middleware('sa_perm:audit_logs,view')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    });

    // Panel users & custom roles
    Route::get('/superadmin-users', [SuperAdminUserController::class, 'index'])->name('superadmin-users.index')->middleware('sa_perm:users,view');
    Route::middleware('sa_perm:users,create')->group(function () {
        Route::get('/superadmin-users/create', [SuperAdminUserController::class, 'create'])->name('superadmin-users.create');
        Route::post('/superadmin-users', [SuperAdminUserController::class, 'store'])->name('superadmin-users.store');
    });
    Route::middleware('sa_perm:users,edit')->group(function () {
        Route::get('/superadmin-users/{superadmin}/edit', [SuperAdminUserController::class, 'edit'])->name('superadmin-users.edit');
        Route::put('/superadmin-users/{superadmin}', [SuperAdminUserController::class, 'update'])->name('superadmin-users.update');
        Route::post('/superadmin-users/{superadmin}/toggle', [SuperAdminUserController::class, 'toggle'])->name('superadmin-users.toggle');
        Route::post('/superadmin-users/{superadmin}/reset-totp', [SuperAdminUserController::class, 'resetTotp'])->name('superadmin-users.reset-totp');
    });

    Route::get('/superadmin-roles', [SuperAdminRoleController::class, 'index'])->name('superadmin-roles.index')->middleware('sa_perm:roles,view');
    Route::post('/superadmin-roles', [SuperAdminRoleController::class, 'store'])->name('superadmin-roles.store')->middleware('sa_perm:roles,create');
    Route::middleware('sa_perm:roles,edit')->group(function () {
        Route::put('/superadmin-roles/{role}', [SuperAdminRoleController::class, 'update'])->name('superadmin-roles.update');
        Route::post('/superadmin-roles/{role}/permissions', [SuperAdminRoleController::class, 'updatePermissions'])->name('superadmin-roles.permissions');
    });
    Route::delete('/superadmin-roles/{role}', [SuperAdminRoleController::class, 'destroy'])->name('superadmin-roles.destroy')->middleware('sa_perm:roles,delete');

    // Notifications — every panel user's own inbox, no permission needed.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    // Header bell dropdown (same behaviour as the HRM app's bell)
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unread'])->name('notifications.unread-count');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/broadcast/{recipient}/read', [NotificationController::class, 'markBroadcastRead'])->name('notifications.broadcast-read');

    // Broadcast Notifications — cross-tenant targeted messaging, writes
    // directly into the shared broadcast_notifications/broadcast_recipients
    // tables (see App\Services\Broadcast\BroadcastComposerService).
    Route::prefix('broadcast')->name('broadcast.')->group(function () {
        // "Send Broadcast" is now a drawer on the index/history page itself
        // (resources/views/broadcast/_send-drawer.blade.php) — no separate
        // /create page.
        Route::get('/', [BroadcastController::class, 'index'])->name('index')->middleware('sa_perm:broadcasts,view');

        // Literal segments MUST be registered before the /{id} wildcard
        // below, or a request to /broadcast/store would match {id}='store'.
        Route::middleware('sa_perm:broadcasts,create')->group(function () {
            Route::post('/store', [BroadcastController::class, 'store'])->name('store');
            Route::post('/preview-count', [BroadcastController::class, 'previewCount'])->name('preview-count')->middleware('throttle:30,1');
        });

        Route::get('/{id}', [BroadcastController::class, 'show'])->name('show')->middleware('sa_perm:broadcasts,view');
    });
});
