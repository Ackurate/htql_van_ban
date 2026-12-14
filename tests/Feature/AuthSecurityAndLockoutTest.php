<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityAndLockoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_routes_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
    }

    public function test_login_and_logout_write_exact_single_audit_log_entries(): void
    {
        $user = User::factory()->staff()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, AuditLog::query()->where('action', 'LOGIN_SUCCESS')->where('user_id', $user->id)->count());

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame(1, AuditLog::query()->where('action', 'LOGOUT')->where('user_id', $user->id)->count());
    }

    public function test_five_failed_logins_trigger_temporary_lockout_and_audit_log(): void
    {
        $user = User::factory()->staff()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(5, AuditLog::query()->where('action', 'LOGIN_FAILED')->count());
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->where('action', 'ACCOUNT_TEMP_LOCKED')->where('user_id', $user->id)->count());

        // 6th attempt even with valid password is blocked
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_locked_user_cannot_login_and_logs_blocked_event(): void
    {
        $user = User::factory()->staff()->inactive('Vi phạm quy chế')->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'LOGIN_BLOCKED_INACTIVE',
            'user_id' => $user->id,
        ]);
    }
}
