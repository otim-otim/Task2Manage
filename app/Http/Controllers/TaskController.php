<?php

namespace App\Http\Controllers;

use App\DTOs\TaskDTO;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function __construct(
        protected readonly TaskService $taskService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'tasks' => $this->taskService->index(),
            // Get other users to assign them (excluding current logged-in user or including them)
            'users' => User::select(['id', 'name', 'email'])->get(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task): Response
    {
        return Inertia::render('Task/Show', [
            'task' => $this->taskService->loadRelations($task),
            'users' => User::select(['id', 'name', 'email'])->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $dto = TaskDTO::fromRequest($request);
        $this->taskService->store($dto, Auth::id());

        return redirect()->back()->with('success', 'Task created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $dto = TaskDTO::fromRequest($request);
        $this->taskService->update($task, $dto);

        return redirect()->back()->with('success', 'Task updated successfully.');
    }

    /**
     * Update status and order for Kanban drag-and-drop.
     */
    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $request->validate([
            'status' => 'required|string|in:todo,in-progress,review,done',
            'order' => 'required|integer',
        ]);

        $this->taskService->updateStatus($task, $request->status, $request->order);

        return redirect()->back()->with('success', 'Task moved successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task): RedirectResponse
    {
        $this->taskService->delete($task);

        return redirect()->back()->with('success', 'Task deleted successfully.');
    }
}
