<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuditLogAndUserLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_users_are_blocked_from_admin_routes_and_logged(): void
    {
        $clerk = User::factory()->clerk()->create();
        $leader = User::factory()->leader()->create();
        $staff = User::factory()->staff()->create();

        foreach ([$clerk, $leader, $staff] as $actor) {
            $this->actingAs($actor)->get(route('admin.audit-logs.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.departments.index'))->assertForbidden();
        }

        $this->assertSame(9, AuditLog::query()->where('action', 'ACCESS_DENIED')->count());
    }

    public function test_admin_can_view_and_filter_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $clerk = User::factory()->clerk()->create();

        AuditLog::create([
            'user_id' => $clerk->id,
            'actor_role' => UserRole::Clerk->value,
            'action' => 'CREATE_DOC',
            'new_values' => ['document_number' => 'FILTER-01'],
            'created_at' => now()->subDay(),
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'actor_role' => UserRole::Admin->value,
            'action' => 'USER_LOCKED',
            'new_values' => ['reason' => 'FILTER-02'],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.audit-logs.index', [
            'action' => 'CREATE_DOC',
            'user_id' => $clerk->id,
            'actor_role' => UserRole::Clerk->value,
            'from_date' => now()->subDays(2)->toDateString(),
            'to_date' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('FILTER-01');
        $response->assertDontSee('FILTER-02');
    }

    public function test_admin_user_crud_and_department_crud_log_without_exposing_password_hashes(): void
    {
        $admin = User::factory()->admin()->create();
        $dept = Department::factory()->create(['code' => 'P_OLD', 'name' => 'Phòng Cũ']);

        $this->actingAs($admin)->post(route('admin.departments.store'), [
            'code' => 'P_NEW',
            'name' => 'Phòng Mới',
        ])->assertRedirect(route('admin.departments.index'));

        $newDept = Department::query()->where('code', 'P_NEW')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['action' => 'CREATE_DEPARTMENT', 'target_id' => $newDept->id]);

        $this->actingAs($admin)->put(route('admin.departments.update', $dept), [
            'code' => 'P_OLD',
            'name' => 'Phòng Đã Đổi Tên',
            'is_active' => true,
        ])->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('audit_logs', ['action' => 'UPDATE_DEPARTMENT', 'target_id' => $dept->id]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Nhân viên Mới',
            'email' => 'newstaff@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'role' => UserRole::Staff->value,
            'department_id' => $newDept->id,
        ])->assertRedirect(route('admin.users.index'));

        $createdUser = User::query()->where('email', 'newstaff@example.com')->firstOrFail();
        $this->assertNotNull($createdUser->email_verified_at);

        $createLog = AuditLog::query()->where('action', 'CREATE_USER')->where('target_id', $createdUser->id)->firstOrFail();
        $this->assertArrayNotHasKey('password', $createLog->new_values ?? []);
    }

    public function test_locking_user_immediately_invalidates_session_and_unlock_clears_rate_limiter(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        // Admin cannot self-lock
        $this->actingAs($admin)->post(route('admin.users.lock', $admin), [
            'locked_reason' => 'Self lock test',
        ])->assertSessionHasErrors('lock');
        $this->assertTrue($admin->fresh()->isActive());

        // Simulate active database session for staff with database session driver enabled
        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            'id' => 'staff-active-session',
            'user_id' => $staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Admin locks staff
        $this->actingAs($admin)->post(route('admin.users.lock', $staff), [
            'locked_reason' => 'Nghi ngờ rò rỉ tài khoản',
        ])->assertRedirect(route('admin.users.index'));

        $staff->refresh();
        $this->assertFalse($staff->isActive());
        $this->assertNotNull($staff->locked_at);
        $this->assertSame('Nghi ngờ rò rỉ tài khoản', $staff->locked_reason);
        $this->assertDatabaseMissing('sessions', ['user_id' => $staff->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'USER_LOCKED', 'target_id' => $staff->id]);

        // Locked user's next authenticated request logs them out and redirects to login
        config(['session.driver' => 'array']);
        $response = $this->actingAs($staff)->get(route('dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();

        // Hit rate limiter then admin unlocks -> rate limiter cleared
        $key = LoginRequest::throttleKeyFor($staff->email);
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 900);
        }
        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5));

        $this->actingAs($admin)->post(route('admin.users.unlock', $staff))
            ->assertRedirect(route('admin.users.index'));

        $staff->refresh();
        $this->assertTrue($staff->isActive());
        $this->assertNull($staff->locked_at);
        $this->assertNull($staff->locked_reason);
        $this->assertFalse(RateLimiter::tooManyAttempts($key, 5));
        $this->assertDatabaseHas('audit_logs', ['action' => 'USER_UNLOCKED', 'target_id' => $staff->id]);
    }
}
