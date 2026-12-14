<?php

namespace Database\Factories;

use App\Enums\ConfidentialityLevel;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'document_number' => sprintf('%03d/%s-VB', fake()->unique()->numberBetween(100, 99999), strtoupper(fake()->lexify('???'))),
            'title' => fake()->sentence(6),
            'summary' => fake()->paragraph(),
            'type' => DocumentType::Incoming,
            'department_id' => Department::factory(),
            'target_department_id' => null,
            'confidentiality' => ConfidentialityLevel::Normal,
            'status' => DocumentStatus::Draft,
            'issued_date' => now()->toDateString(),
            'deadline' => now()->addDays(7)->toDateString(),
            'created_by' => User::factory()->clerk(),
            'approved_by' => null,
            'approved_at' => null,
            'approval_note' => null,
            'completed_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => DocumentStatus::Draft]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn () => ['status' => DocumentStatus::PendingApproval]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => DocumentStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function rejected(?string $note = 'Cần bổ sung hồ sơ'): static
    {
        return $this->state(fn () => [
            'status' => DocumentStatus::Rejected,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => DocumentStatus::Archived,
            'approved_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
    }

    public function normal(): static
    {
        return $this->state(fn () => ['confidentiality' => ConfidentialityLevel::Normal]);
    }

    public function confidential(): static
    {
        return $this->state(fn () => ['confidentiality' => ConfidentialityLevel::Confidential]);
    }

    public function secret(): static
    {
        return $this->state(fn () => ['confidentiality' => ConfidentialityLevel::Secret]);
    }

    public function internalTo(Department $target): static
    {
        return $this->state(fn () => [
            'type' => DocumentType::Internal,
            'target_department_id' => $target->id,
        ]);
    }
}
