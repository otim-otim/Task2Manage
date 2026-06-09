<?php

namespace App\DTOs;

use Illuminate\Http\Request;

class CommentDTO
{
    /**
     * @param int $taskId
     * @param string $comment
     */
    public function __construct(
        public readonly int $taskId,
        public readonly string $comment
    ) {}

    /**
     * Create CommentDTO from array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            taskId: (int) $data['task_id'],
            comment: (string) $data['comment']
        );
    }

    /**
     * Create CommentDTO from Request.
     *
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        return self::fromArray($request->all());
    }

    /**
     * Convert DTO to array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'task_id' => $this->taskId,
            'comment' => $this->comment,
        ];
    }
}
