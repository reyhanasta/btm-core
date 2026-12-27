<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;

class RecordAuthenticationActivity
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;

        $this->audit->record(
            event: 'auth.login',
            description: 'Masuk ke aplikasi',
            subject: $user instanceof Model ? $user : null,
            properties: [
                'guard' => $event->guard,
                'identifier' => $user instanceof User ? $user->email : null,
            ],
            logName: 'auth',
            causer: $user instanceof Model ? $user : null,
        );
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user;

        $this->audit->record(
            event: 'auth.logout',
            description: 'Keluar dari aplikasi',
            subject: $user instanceof Model ? $user : null,
            properties: [
                'guard' => $event->guard,
                'identifier' => $user instanceof User ? $user->email : null,
            ],
            logName: 'auth',
            causer: $user instanceof Model ? $user : null,
        );
    }

    public function handleFailed(Failed $event): void
    {
        $credentials = $event->credentials;

        $this->audit->record(
            event: 'auth.failed',
            description: 'Percobaan masuk gagal',
            properties: [
                'guard' => $event->guard,
                'identifier' => $credentials['email'] ?? $credentials['username'] ?? null,
            ],
            logName: 'auth',
        );
    }
}
