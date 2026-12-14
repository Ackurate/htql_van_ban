<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_throws_logic_exception_on_update(): void
    {
        $log = AuditLog::create([
            'action' => 'LOGIN_SUCCESS',
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(LogicException::class);

        $log->update(['action' => 'TAMPERED']);
    }

    public function test_audit_log_throws_logic_exception_on_delete(): void
    {
        $log = AuditLog::create([
            'action' => 'CREATE_DOC',
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(LogicException::class);

        $log->delete();
    }

    public function test_audit_log_throws_logic_exception_on_force_delete(): void
    {
        $log = AuditLog::create([
            'action' => 'ACCESS_DENIED',
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(LogicException::class);

        $log->forceDelete();
    }

    public function test_audit_log_policy_forbids_update_and_delete_even_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $log = AuditLog::create(['action' => 'LOGIN_SUCCESS']);

        $this->assertTrue($admin->can('viewAny', AuditLog::class));
        $this->assertTrue($admin->can('view', $log));
        $this->assertFalse($admin->can('update', $log));
        $this->assertFalse($admin->can('delete', $log));
        $this->assertFalse($admin->can('forceDelete', $log));
    }
}
