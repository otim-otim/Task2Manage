<?php

namespace App\DTOs;

use Illuminate\Http\Request;

class TaskDTO
{
    /**
     * @param string $title
     * @param string|null $description
     * @param string $status
     * @param string|null $priority
     * @param string|null $dueDate
     * @param int $order
     * @param array<int> $assigneeIds
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly string $status = 'todo',
        public readonly ?string $priority = null,
        public readonly ?string $dueDate = null,
        public readonly int $order = 0,
        public readonly array $assigneeIds = []
    ) {}

    /**
     * Create TaskDTO from array or request.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: (string) $data['title'],
            description: isset($data['description']) ? (string) $data['description'] : null,
            status: isset($data['status']) ? (string) $data['status'] : 'todo',
            priority: isset($data['priority']) ? (string) $data['priority'] : null,
            dueDate: isset($data['due_date']) ? (string) $data['due_date'] : null,
            order: isset($data['order']) ? (int) $data['order'] : 0,
            assigneeIds: isset($data['assignee_ids']) && is_array($data['assignee_ids']) ? array_map('intval', $data['assignee_ids']) : []
        );
    }

    /**
     * Create TaskDTO from Request.
     *
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        return self::fromArray($request->all());
    }

    /**
     * Convert DTO to Eloquent fillable array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->dueDate,
            'order' => $this->order,
        ];
    }
}
