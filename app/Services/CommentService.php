<?php

namespace App\Services;

use App\DTOs\CommentDTO;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Collection;

class CommentService
{
    /**
     * Get all comments for a specific task.
     *
     * @param int $taskId
     * @return Collection<int, Comment>
     */
    public function index(int $taskId): Collection
    {
        return Comment::where('task_id', $taskId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Store a comment.
     *
     * @param CommentDTO $dto
     * @param int $userId
     * @return Comment
     */
    public function store(CommentDTO $dto, int $userId): Comment
    {
        $comment = Comment::create([
            'user_id' => $userId,
            'task_id' => $dto->taskId,
            'comment' => $dto->comment,
        ]);

        return $comment->load('user');
    }

    /**
     * Update comment.
     *
     * @param Comment $comment
     * @param string $commentText
     * @return Comment
     */
    public function edit(Comment $comment, string $commentText): Comment
    {
        $comment->update([
            'comment' => $commentText,
        ]);

        return $comment->load('user');
    }

    /**
     * Delete comment.
     *
     * @param Comment $comment
     * @return bool|null
     */
    public function delete(Comment $comment): ?bool
    {
        return $comment->delete();
    }
}
