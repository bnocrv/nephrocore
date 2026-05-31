<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserCanAccessModule;
use App\Http\Middleware\EnsureSensitiveActionConfirmed;
use App\Http\Middleware\EnsureUnitContext;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsurePasswordIsRecentlyChanged;
use App\Http\Middleware\EnsurePasswordWasChanged;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\AddSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        \App\Modules\Inventory\Console\Commands\CheckInventoryExpirationsCommand::class,
        \App\Modules\Inventory\Console\Commands\CheckInventoryRecallsCommand::class,
        \App\Modules\Financial\Console\Commands\GenerateFinancialKpiSnapshotsCommand::class,
        \App\Modules\Core\Console\Commands\NephroCoreSystemCheckCommand::class,
        \App\Modules\Core\Console\Commands\PrepareDemoEnvironmentCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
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
