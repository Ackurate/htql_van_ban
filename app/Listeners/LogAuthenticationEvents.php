<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Events\Dispatcher;

class LogAuthenticationEvents
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function onLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->auditLogService->record(
            action: 'LOGIN_SUCCESS',
            target: $event->user,
            new: ['email' => $event->user->email],
            actor: $event->user,
        );
    }

    public function onLogout(Logout $event): void
    {
        $actor = $event->user instanceof User ? $event->user : null;

        $this->auditLogService->record(
            action: 'LOGOUT',
            target: $actor,
            new: $actor ? ['email' => $actor->email] : null,
            actor: $actor,
        );
    }

    public function onFailed(Failed $event): void
    {
        $actor = $event->user instanceof User ? $event->user : null;
        $email = $event->credentials['email'] ?? null;

        $this->auditLogService->record(
            action: 'LOGIN_FAILED',
            target: $actor,
            new: array_filter(['email' => is_string($email) ? $email : null]),
            actor: $actor,
        );
    }

    public function onLockout(Lockout $event): void
    {
        $email = $event->request->input('email');
        $actor = is_string($email) && $email !== ''
            ? User::query()->where('email', $email)->first()
            : null;

        $this->auditLogService->record(
            action: 'ACCOUNT_TEMP_LOCKED',
            target: $actor,
            new: array_filter([
                'email' => is_string($email) ? $email : null,
                'lockout_seconds' => config('document.auth.lockout_seconds'),
            ]),
            actor: $actor,
        );
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'onLogin']);
        $events->listen(Logout::class, [self::class, 'onLogout']);
        $events->listen(Failed::class, [self::class, 'onFailed']);
        $events->listen(Lockout::class, [self::class, 'onLockout']);
    }
}
