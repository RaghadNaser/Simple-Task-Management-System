<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTaskRequest;
use App\Http\Requests\CreateTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function __construct(
        protected TaskService $taskService
    ) {}

    public function index(Request $request): Response
    {
        $data = $this->taskService->getTasksForWeb($request);
        
        return Inertia::render('Tasks/Index', $data);
    }

    public function store(CreateTaskRequest $request): JsonResponse
    {
        try {
            $task = $this->taskService->create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Task created successfully.',
                'data' => ['task' => $task],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function assign(AssignTaskRequest $request, Task $task): JsonResponse
    {
        try {
            $validated = $request->validated();
            $ownerId = $request->input('owner_id', $task->owner_id);
            
            $updatedTask = $this->taskService->assign(
                $task,
                (int) $validated['user_id'],
                (int) $ownerId
            );

            return response()->json([
                'success' => true,
                'message' => 'Task assigned successfully.',
                'data' => ['task' => $updatedTask],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
