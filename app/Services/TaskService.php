<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function create(array $data): Task
    {
        $owner = User::find($data['owner_id']);
        if (!$owner) {
            throw ValidationException::withMessages([
                'owner_id' => 'The selected owner does not exist.',
            ]);
        }

        $task = Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'owner_id' => $data['owner_id'],
            'status' => $data['status'] ?? 'pending',
        ]);

        return $task->fresh(['owner', 'assignedUser']);
    }

    public function assign(Task $task, int $userId, int $ownerId): Task
    {
        if (!$task->isOwnedBy($ownerId)) {
            throw ValidationException::withMessages([
                'task' => 'You do not have permission to assign this task.',
            ]);
        }

        $user = User::find($userId);
        if (!$user) {
            throw ValidationException::withMessages([
                'user_id' => 'The selected user does not exist.',
            ]);
        }

        if ($task->assigned_to === $userId) {
            throw ValidationException::withMessages([
                'user_id' => 'The task is already assigned to this user.',
            ]);
        }

        if ($task->isCompleted()) {
            throw ValidationException::withMessages([
                'task' => 'Completed tasks cannot be reassigned.',
            ]);
        }

        $task->assigned_to = $userId;
        $task->save();

        return $task->fresh(['owner', 'assignedUser']);
    }

    public function getTasksForWeb(Request $request): array
    {
        $query = Task::with(['owner', 'assignedUser']);
        
        if ($request->has('owner_id') && $request->owner_id) {
            $query->where('owner_id', $request->owner_id);
        }
        
        if ($request->has('assigned_to') && $request->assigned_to) {
            $query->where('assigned_to', $request->assigned_to);
        }
        
        $tasks = $query->get();
        $users = User::select('id', 'name', 'email')->get();
        
        return [
            'tasks' => $tasks,
            'users' => $users,
            'filters' => [
                'owner_id' => $request->owner_id,
                'assigned_to' => $request->assigned_to,
            ],
        ];
    }
}