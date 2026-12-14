<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationEvents;
use App\Models\AuditLog;
use App\Models\Document;
use App\Policies\AuditLogPolicy;
use App\Policies\DocumentPolicy;
use App\Services\AuditLogService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditLogService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        Event::subscribe(LogAuthenticationEvents::class);

        Paginator::defaultView('vendor.pagination.archival');
    }
}
