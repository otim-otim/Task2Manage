<?php

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

test('guests cannot view dashboard or create tasks', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->post(route('tasks.store'), ['title' => 'Test Task'])->assertRedirect(route('login'));
});

test('authenticated users can create a task', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $payload = [
        'title' => 'New Kanban Task',
        'description' => 'Detailed description here',
        'status' => 'todo',
        'priority' => 'high',
        'due_date' => '2026-06-12',
    ];

    $response = $this->post(route('tasks.store'), $payload);

    $response->assertRedirect();
    $this->assertDatabaseHas('tasks', [
        'title' => 'New Kanban Task',
        'user_id' => $user->id,
        'status' => 'todo',
        'priority' => 'high',
    ]);
});

test('authenticated users can create a task with multiple assignees', function () {
    $creator = User::factory()->create();
    $assignee1 = User::factory()->create();
    $assignee2 = User::factory()->create();

    $this->actingAs($creator);

    $payload = [
        'title' => 'Assigned Task',
        'status' => 'in-progress',
        'assignee_ids' => [$assignee1->id, $assignee2->id],
    ];

    $response = $this->post(route('tasks.store'), $payload);

    $response->assertRedirect();

    $task = Task::where('title', 'Assigned Task')->first();
    expect($task)->not->toBeNull();
    expect($task->assignees)->toHaveCount(2);
    expect($task->assignees->pluck('id')->toArray())->toContain($assignee1->id, $assignee2->id);
});

test('authenticated users can update task status and order for Kanban', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id, 'status' => 'todo', 'order' => 0]);

    $this->actingAs($user);

    $response = $this->put(route('tasks.update-status', $task), [
        'status' => 'in-progress',
        'order' => 5,
    ]);

    $response->assertRedirect();
    $task->refresh();
    expect($task->status)->toBe('in-progress');
    expect($task->order)->toBe(5);
});

test('users can add comments to a task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    $this->actingAs($user);

    $response = $this->post(route('comments.store'), [
        'task_id' => $task->id,
        'comment' => 'This is a test comment',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('comments', [
        'task_id' => $task->id,
        'user_id' => $user->id,
        'comment' => 'This is a test comment',
    ]);
});

test('comment owner can delete comment but others cannot', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $comment = Comment::create([
        'task_id' => Task::factory()->create()->id,
        'user_id' => $owner->id,
        'comment' => 'Some comment',
    ]);

    // Try deleting as other user
    $this->actingAs($otherUser);
    $this->delete(route('comments.destroy', $comment))->assertStatus(403);

    // Delete as owner
    $this->actingAs($owner);
    $this->delete(route('comments.destroy', $comment))->assertRedirect();
    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

test('authenticated users can view task details page', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    $response = $this->get(route('tasks.show', $task));

    $response->assertOk();
});
