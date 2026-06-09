<?php

namespace App\Services;

use App\DTOs\TaskDTO;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TaskService
{
    /**
     * Get all tasks with relationships.
     *
     * @return Collection<int, Task>
     */
    public function index(): Collection
    {
        return Task::with(['creator', 'assignees'])
            ->orderBy('order')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Load relations for a task.
     *
     * @param Task $task
     * @return Task
     */
    public function loadRelations(Task $task): Task
    {
        return $task->load(['creator', 'assignees', 'comments.user']);
    }

    /**
     * Store a new task.
     *
     * @param TaskDTO $dto
     * @param int $creatorId
     * @return Task
     */
    public function store(TaskDTO $dto, int $creatorId): Task
    {
        return DB::transaction(function () use ($dto, $creatorId) {
            /** @var Task $task */
            $task = Task::create(array_merge(
                $dto->toArray(),
                ['user_id' => $creatorId]
            ));

            if (!empty($dto->assigneeIds)) {
                $task->assignees()->sync($dto->assigneeIds);
            }

            return $task->load(['creator', 'assignees']);
        });
    }

    /**
     * Update an existing task.
     *
     * @param Task $task
     * @param TaskDTO $dto
     * @return Task
     */
    public function update(Task $task, TaskDTO $dto): Task
    {
        return DB::transaction(function () use ($task, $dto) {
            $task->update($dto->toArray());

            // Sync assignees (empty array will detach all)
            $task->assignees()->sync($dto->assigneeIds);

            return $task->load(['creator', 'assignees']);
        });
    }

    /**
     * Update status and order only (for drag-and-drop Kanban moves).
     *
     * @param Task $task
     * @param string $status
     * @param int $order
     * @return Task
     */
    public function updateStatus(Task $task, string $status, int $order): Task
    {
        $task->update([
            'status' => $status,
            'order' => $order,
        ]);

        return $task->load(['creator', 'assignees']);
    }

    /**
     * Delete a task.
     *
     * @param Task $task
     * @return bool|null
     */
    public function delete(Task $task): ?bool
    {
        return DB::transaction(function () use ($task) {
            $task->assignees()->detach();
            return $task->delete();
        });
    }
}
