<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Setup test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test successful task assignment.
     * 
     * Scenario: A user successfully assigns their task to another user.
     */
    public function test_user_can_assign_task_to_another_user(): void
    {
        // Setup: Create users and a task
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => null,
            'status' => 'pending',
        ]);

        // Action: Make POST request to assign endpoint
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Check response and database
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'task' => [
                        'id',
                        'title',
                        'description',
                        'owner_id',
                        'assigned_to',
                        'status',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Task assigned successfully.',
            ]);

        // Verify task was updated in database
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => $assignee->id,
        ]);

        // Refresh task from database
        $task->refresh();
        $this->assertEquals($assignee->id, $task->assigned_to);
    }

    /**
     * Test assignment fails when user does not own the task.
     * 
     * Scenario: A user tries to assign a task they don't own.
     */
    public function test_user_cannot_assign_task_they_dont_own(): void
    {
        // Setup: Create users and a task owned by someone else
        $owner = User::factory()->create();
        $unauthorizedUser = User::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => null,
            'status' => 'pending',
        ]);

        // Action: Unauthorized user tries to assign the task
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $unauthorizedUser->id, // Wrong owner
        ]);

        // Assertions: Should return 422 with error message
        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ])
            ->assertJson([
                'success' => false,
            ]);

        // Verify task was NOT updated
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => null, // Should remain unchanged
        ]);
    }

    /**
     * Test assignment fails when user_id is missing.
     * 
     * Scenario: Request validation fails when required field is missing.
     */
    public function test_assignment_fails_when_user_id_is_missing(): void
    {
        // Setup: Create users and a task
        $owner = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
        ]);

        // Action: Make request without user_id
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should return 422 validation error
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    /**
     * Test assignment fails when user does not exist.
     * 
     * Scenario: Request validation fails when user_id doesn't exist in database.
     */
    public function test_assignment_fails_when_user_does_not_exist(): void
    {
        // Setup: Create owner and task
        $owner = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
        ]);

        // Action: Try to assign to non-existent user
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => 99999, // Non-existent user ID
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should return 422 validation error
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    /**
     * Test assignment fails when task is already assigned to the same user.
     * 
     * Scenario: Prevent duplicate assignment to the same user.
     */
    public function test_assignment_fails_when_already_assigned_to_same_user(): void
    {
        // Setup: Create users and a task already assigned
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => $assignee->id,
            'status' => 'pending',
        ]);

        // Action: Try to assign to the same user again
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should return 422 validation error
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    /**
     * Test assignment fails when task is completed.
     * 
     * Scenario: Completed tasks cannot be reassigned.
     */
    public function test_assignment_fails_when_task_is_completed(): void
    {
        // Setup: Create users and a completed task
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => null,
            'status' => 'completed',
        ]);

        // Action: Try to assign completed task
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should return 422 with error
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // Verify task was NOT updated
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => null,
            'status' => 'completed',
        ]);
    }

    /**
     * Test assignment succeeds when reassigning to a different user.
     * 
     * Scenario: Owner can reassign task from one user to another.
     */
    public function test_owner_can_reassign_task_to_different_user(): void
    {
        // Setup: Create users and a task assigned to first user
        $owner = User::factory()->create();
        $firstAssignee = User::factory()->create();
        $secondAssignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => $firstAssignee->id,
            'status' => 'in_progress',
        ]);

        // Action: Reassign to different user
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $secondAssignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should succeed
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Verify task was updated
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => $secondAssignee->id,
        ]);
    }

    /**
     * Test assignment fails when task does not exist.
     * 
     * Scenario: 404 error when task ID is invalid.
     */
    public function test_assignment_fails_when_task_does_not_exist(): void
    {
        // Setup: Create users
        $owner = User::factory()->create();
        $assignee = User::factory()->create();

        // Action: Try to assign non-existent task
        $response = $this->postJson("/api/tasks/99999/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Should return 404
        $response->assertStatus(404);
    }

    /**
     * Test response includes task relationships.
     * 
     * Scenario: Response should include owner and assigned user data.
     */
    public function test_response_includes_task_relationships(): void
    {
        // Setup: Create users and task
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'owner_id' => $owner->id,
            'assigned_to' => null,
        ]);

        // Action: Assign task
        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'user_id' => $assignee->id,
            'owner_id' => $owner->id,
        ]);

        // Assertions: Response should include relationships
        $response->assertStatus(200);
        $responseData = $response->json('data.task');
        
        $this->assertArrayHasKey('owner', $responseData);
        $this->assertArrayHasKey('assigned_user', $responseData);
        $this->assertEquals($owner->id, $responseData['owner']['id']);
        $this->assertEquals($assignee->id, $responseData['assigned_user']['id']);
    }
}

