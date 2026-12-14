<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('department');

        if ($user->isAdmin()) {
            $auditActionBreakdown = AuditLog::query()
                ->toBase()
                ->selectRaw('action, COUNT(*) as total')
                ->groupBy('action')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->map(fn (object $row): array => [
                    'action' => (string) $row->action,
                    'count' => (int) $row->total,
                ]);

            $rawRoleCounts = User::query()
                ->toBase()
                ->selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role');

            $roleBreakdown = collect(UserRole::cases())
                ->map(fn (UserRole $role): array => [
                    'key' => $role->value,
                    'label' => $role->label(),
                    'count' => (int) ($rawRoleCounts[$role->value] ?? 0),
                ]);

            return view('dashboard', [
                'user' => $user,
                'stats' => [
                    'users_total' => User::query()->count(),
                    'users_locked' => User::query()->where('is_active', false)->count(),
                    'departments_total' => Department::query()->count(),
                    'audit_logs_total' => AuditLog::query()->count(),
                    'access_denied_recent' => AuditLog::query()->where('action', 'ACCESS_DENIED')->count(),
                ],
                'recentDocuments' => collect(),
                'recentAuditLogs' => AuditLog::query()->with('user')->latest('created_at')->limit(8)->get(),
                'auditActionBreakdown' => $auditActionBreakdown,
                'roleBreakdown' => $roleBreakdown,
                'statusBreakdown' => collect(),
                'typeBreakdown' => collect(),
                'overdueCount' => 0,
            ]);
        }

        $visibleQuery = Document::query()->visibleTo($user);

        $stats = [
            'visible_total' => (clone $visibleQuery)->count(),
            'pending_approval' => (clone $visibleQuery)->where('status', DocumentStatus::PendingApproval->value)->count(),
            'approved' => (clone $visibleQuery)->where('status', DocumentStatus::Approved->value)->count(),
            'archived' => (clone $visibleQuery)->where('status', DocumentStatus::Archived->value)->count(),
        ];

        if ($user->isClerk()) {
            $stats['draft_or_rejected'] = (clone $visibleQuery)
                ->whereIn('status', [DocumentStatus::Draft->value, DocumentStatus::Rejected->value])
                ->count();
        }

        if ($user->isStaff()) {
            $stats['my_pending_assignments'] = DocumentAssignment::query()
                ->where('user_id', $user->id)
                ->where('status', '!=', AssignmentStatus::Completed->value)
                ->count();
        }

        $rawStatusCounts = (clone $visibleQuery)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusBreakdown = collect(DocumentStatus::cases())
            ->map(fn (DocumentStatus $status): array => [
                'key' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($rawStatusCounts[$status->value] ?? 0),
            ]);

        $rawTypeCounts = (clone $visibleQuery)
            ->toBase()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $typeBreakdown = collect(DocumentType::cases())
            ->map(fn (DocumentType $type): array => [
                'key' => $type->value,
                'label' => $type->label(),
                'count' => (int) ($rawTypeCounts[$type->value] ?? 0),
            ]);

        $overdueCount = (clone $visibleQuery)
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', now()->toDateString())
            ->where('status', '!=', DocumentStatus::Archived->value)
            ->count();

        $recentDocuments = (clone $visibleQuery)
            ->with(['department', 'targetDepartment', 'creator'])
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'stats' => $stats,
            'recentDocuments' => $recentDocuments,
            'recentAuditLogs' => collect(),
            'statusBreakdown' => $statusBreakdown,
            'typeBreakdown' => $typeBreakdown,
            'overdueCount' => $overdueCount,
            'auditActionBreakdown' => collect(),
            'roleBreakdown' => collect(),
        ]);
    }
}
