<?php

namespace App\Http\Requests;

use App\Enums\AssignmentStatus;
use App\Models\Document;
use App\Models\DocumentAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Document|null $document */
        $document = $this->route('document');
        /** @var DocumentAssignment|null $assignment */
        $assignment = $this->route('assignment');

        if (! $document || ! $assignment) {
            return false;
        }

        if ($assignment->document_id !== $document->id) {
            abort(404);
        }

        return $this->user()?->can('process', [$document, $assignment]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    AssignmentStatus::InProgress->value,
                    AssignmentStatus::Completed->value,
                ]),
            ],
            'progress_note' => [
                'nullable',
                'required_if:status,'.AssignmentStatus::Completed->value,
                'string',
            ],
        ];
    }
}
