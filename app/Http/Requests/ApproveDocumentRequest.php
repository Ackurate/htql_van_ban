<?php

namespace App\Http\Requests;

use App\Enums\AssignmentPermission;
use App\Enums\UserRole;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Document|null $document */
        $document = $this->route('document');

        return $document !== null && ($this->user()?->can('approve', $document) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'approval_note' => ['nullable', 'string'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Staff->value)
                    ->where('is_active', true),
            ],
            'instruction' => ['nullable', 'string'],
            'permission' => [
                'nullable',
                Rule::in([
                    AssignmentPermission::View->value,
                    AssignmentPermission::Process->value,
                ]),
            ],
        ];
    }
}
