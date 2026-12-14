<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LockUserRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $users = User::query()
            ->with('department')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'email_verified_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'CREATE_USER',
            target: $user,
            new: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'department_id' => $user->department_id,
                'is_active' => $user->is_active,
            ],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Đã tạo tài khoản người dùng.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'departments' => Department::query()->orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value,
            'department_id' => $user->department_id,
            'is_active' => $user->is_active,
        ];

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
        ];

        if ($request->has('is_active')) {
            $payload['is_active'] = $request->boolean('is_active');
        }

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        $this->auditLogService->record(
            action: 'UPDATE_USER',
            target: $user,
            old: $oldValues,
            new: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'department_id' => $user->department_id,
                'is_active' => $user->is_active,
                'password_changed' => ! empty($validated['password']),
            ],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Đã cập nhật người dùng.');
    }

    public function lock(LockUserRequest $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()
                ->back()
                ->withErrors(['lock' => 'Không thể tự khóa tài khoản Quản trị viên đang đăng nhập.']);
        }

        $reason = $request->validated()['locked_reason'];

        DB::transaction(function () use ($request, $user, $reason): void {
            $oldActive = $user->is_active;

            $user->update([
                'is_active' => false,
                'locked_at' => now(),
                'locked_reason' => $reason,
            ]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $this->auditLogService->record(
                action: 'USER_LOCKED',
                target: $user,
                old: ['is_active' => $oldActive],
                new: ['is_active' => false, 'locked_reason' => $reason],
                actor: $request->user(),
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Đã khóa tài khoản và thu hồi toàn bộ phiên đăng nhập.');
    }

    public function unlock(Request $request, User $user): RedirectResponse
    {
        $user->update([
            'is_active' => true,
            'locked_at' => null,
            'locked_reason' => null,
        ]);

        RateLimiter::clear(LoginRequest::throttleKeyFor($user->email));

        $this->auditLogService->record(
            action: 'USER_UNLOCKED',
            target: $user,
            old: ['is_active' => false],
            new: ['is_active' => true],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Đã mở khóa tài khoản.');
    }
}
