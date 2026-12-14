<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function record(
        string $action,
        ?Model $target = null,
        ?array $old = null,
        ?array $new = null,
        ?User $actor = null,
        ?string $targetType = null,
        ?int $targetId = null,
    ): AuditLog {
        $resolvedActor = $actor ?? auth()->user();
        $request = request();

        $resolvedTargetType = $target ? $target::class : $targetType;
        $resolvedTargetId = $target ? $target->getKey() : $targetId;

        return AuditLog::create([
            'user_id' => $resolvedActor?->getKey(),
            'actor_role' => $resolvedActor?->role?->value,
            'action' => $action,
            'target_type' => $resolvedTargetType,
            'target_id' => $resolvedTargetId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
