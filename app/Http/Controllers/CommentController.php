<?php

namespace App\Http\Controllers;

use App\DTOs\CommentDTO;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function __construct(
        protected readonly CommentService $commentService
    ) {}

    /**
     * Display a listing of comments for a task.
     */
    public function index(int $taskId)
    {
        return response()->json($this->commentService->index($taskId));
    }

    /**
     * Store a newly created comment.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'task_id' => 'required|exists:tasks,id',
            'comment' => 'required|string|max:1000',
        ]);

        $dto = CommentDTO::fromArray($validated);
        $this->commentService->store($dto, Auth::id());

        return redirect()->back()->with('success', 'Comment added.');
    }

    /**
     * Remove the specified comment.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        // Enforce basic auth logic: only author can delete
        if ($comment->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $this->commentService->delete($comment);

        return redirect()->back()->with('success', 'Comment deleted.');
    }
}
