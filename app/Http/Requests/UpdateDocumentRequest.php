<?php

namespace App\Http\Requests;

use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Services\AttachmentStorageService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Document|null $document */
        $document = $this->route('document');
        $maxSizeKb = (int) config('document.max_file_size_kb', 20480);
        $extensions = implode(',', config('document.allowed_extensions', ['pdf', 'docx']));

        return [
            'document_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('documents', 'document_number')->ignore($document?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'type' => ['required', Rule::enum(DocumentType::class)],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where('is_active', true),
            ],
            'target_department_id' => [
                'nullable',
                'required_if:type,'.DocumentType::Internal->value,
                'integer',
                Rule::exists('departments', 'id')->where('is_active', true),
                'different:department_id',
            ],
            'confidentiality' => ['required', Rule::enum(ConfidentialityLevel::class)],
            'issued_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:issued_date'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => [
                'file',
                "extensions:{$extensions}",
                "max:{$maxSizeKb}",
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    try {
                        app(AttachmentStorageService::class)->validateFile($value);
                    } catch (InvalidArgumentException $e) {
                        $fail($e->getMessage());
                    }
                },
            ],
        ];
    }
}
