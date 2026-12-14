<?php

namespace App\Models;

use App\Enums\AssignmentPermission;
use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'user_id',
        'assigned_by',
        'permission',
        'instruction',
        'status',
        'progress_note',
        'completed_at',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'permission' => AssignmentPermission::class,
            'status' => AssignmentStatus::class,
            'completed_at' => 'datetime',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
