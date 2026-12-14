<?php

namespace App\Models;

use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'document_number',
        'title',
        'summary',
        'type',
        'department_id',
        'target_department_id',
        'confidentiality',
        'status',
        'issued_date',
        'deadline',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_note',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'confidentiality' => ConfidentialityLevel::class,
            'status' => DocumentStatus::class,
            'issued_date' => 'date',
            'deadline' => 'date',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function targetDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'target_department_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DocumentAssignment::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isClerk()) {
            return $query;
        }

        if ($user->isLeader()) {
            if (! $user->department_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($user): void {
                $q->where(function (Builder $sub) use ($user): void {
                    $sub->where('department_id', $user->department_id)
                        ->where('status', '!=', DocumentStatus::Draft->value);
                })->orWhere(function (Builder $sub) use ($user): void {
                    $sub->where('type', DocumentType::Internal->value)
                        ->where('target_department_id', $user->department_id)
                        ->whereIn('status', [
                            DocumentStatus::Approved->value,
                            DocumentStatus::Archived->value,
                        ]);
                });
            });
        }

        if ($user->isStaff()) {
            return $query->where(function (Builder $q) use ($user): void {
                $q->where(function (Builder $sub) use ($user): void {
                    $sub->whereNotIn('status', [
                        DocumentStatus::Draft->value,
                        DocumentStatus::Rejected->value,
                    ])->whereHas('assignments', function (Builder $a) use ($user): void {
                        $a->where('user_id', $user->id);
                    });
                });

                if ($user->department_id) {
                    $q->orWhere(function (Builder $sub) use ($user): void {
                        $sub->where('confidentiality', ConfidentialityLevel::Normal->value)
                            ->whereIn('status', [
                                DocumentStatus::Approved->value,
                                DocumentStatus::Archived->value,
                            ])
                            ->where(function (Builder $dept) use ($user): void {
                                $dept->where('department_id', $user->department_id)
                                    ->orWhere(function (Builder $internal) use ($user): void {
                                        $internal->where('type', DocumentType::Internal->value)
                                            ->where('target_department_id', $user->department_id);
                                    });
                            });
                    });
                }
            });
        }

        return $query->whereRaw('1 = 0');
    }
}
