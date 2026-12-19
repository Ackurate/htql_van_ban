<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Models\Department;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        return view('admin.departments.index', [
            'departments' => Department::query()->withCount('users')->orderBy('code')->get(),
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $department = Department::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        $this->auditLogService->record(
            action: 'CREATE_DEPARTMENT',
            target: $department,
            new: [
                'code' => $department->code,
                'name' => $department->name,
                'is_active' => $department->is_active,
            ],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.departments.index')
            ->with('status', 'Đã thêm đơn vị trực thuộc.');
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $validated = $request->validated();

        $oldValues = [
            'code' => $department->code,
            'name' => $department->name,
            'is_active' => $department->is_active,
        ];

        $department->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $department->is_active,
        ]);

        $this->auditLogService->record(
            action: 'UPDATE_DEPARTMENT',
            target: $department,
            old: $oldValues,
            new: [
                'code' => $department->code,
                'name' => $department->name,
                'is_active' => $department->is_active,
            ],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.departments.index')
            ->with('status', 'Đã cập nhật đơn vị trực thuộc.');
    }
}
