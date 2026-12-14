<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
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
        $user = $request->user();

        if ($user->isAdmin()) {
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
        ]);
    }
}
