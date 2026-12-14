<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $query = AuditLog::query()->with('user');

        if ($userId = $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($action = trim($request->string('action')->toString())) {
            $query->where('action', $action);
        }

        if ($actorRole = trim($request->string('actor_role')->toString())) {
            $query->where('actor_role', $actorRole);
        }

        if ($fromDate = $request->string('from_date')->toString()) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate = $request->string('to_date')->toString()) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $auditLogs = $query->latest('created_at')->latest('id')->paginate(25)->withQueryString();

        return view('admin.audit-logs.index', [
            'auditLogs' => $auditLogs,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'roles' => UserRole::cases(),
        ]);
    }
}
