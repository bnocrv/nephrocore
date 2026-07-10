<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsurePasswordIsRecentlyChanged;
use App\Http\Middleware\EnsurePasswordWasChanged;
use App\Http\Middleware\EnsurePatientPortalAccountIsActive;
use App\Http\Middleware\EnsureSensitiveActionConfirmed;
use App\Http\Middleware\EnsureUnitContext;
use App\Http\Middleware\EnsureUserCanAccessModule;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Modules\Clinical\Console\Commands\ImportLaboratoryResultsCommand;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Console\Commands\NephroCoreSystemCheckCommand;
use App\Modules\Core\Console\Commands\PrepareDemoEnvironmentCommand;
use App\Modules\Core\Console\Commands\ProductionReadinessCommand;
use App\Modules\Financial\Console\Commands\GenerateFinancialKpiSnapshotsCommand;
use App\Modules\Inventory\Console\Commands\CheckInventoryExpirationsCommand;
use App\Modules\Inventory\Console\Commands\CheckInventoryRecallsCommand;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        CheckInventoryExpirationsCommand::class,
        CheckInventoryRecallsCommand::class,
        GenerateFinancialKpiSnapshotsCommand::class,
        ImportLaboratoryResultsCommand::class,
        NephroCoreSystemCheckCommand::class,
        PrepareDemoEnvironmentCommand::class,
        ProductionReadinessCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX
        );

        $middleware->validateCsrfTokens(except: [
            'integrations/tdms/measurements',
        ]);

        $middleware->appendToGroup('web', AddSecurityHeaders::class);
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'panel.access' => EnsureUserCanAccessPanel::class,
            'password.recent' => EnsurePasswordIsRecentlyChanged::class,
            'force.password.change' => EnsurePasswordWasChanged::class,
            'permission' => EnsureUserHasPermission::class,
            'role' => EnsureUserHasRole::class,
            'module.access' => EnsureUserCanAccessModule::class,
            'sensitive.confirmed' => EnsureSensitiveActionConfirmed::class,
            'unit.context' => EnsureUnitContext::class,
            'patient.active' => EnsurePatientPortalAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (AuthorizationException $e): void {
            app(AuditLogger::class)->blocked('access.authorization_denied', request()->user(), [
                'message' => $e->getMessage(),
                'route' => request()->route()?->getName(),
            ], request());
        });
    })->create();
