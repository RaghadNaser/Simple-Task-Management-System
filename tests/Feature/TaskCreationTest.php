<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful task creation.
     * 
     * Scenario: A user successfully creates a new task.
     */
    public function test_user_can_create_task(): void
    {
        // Setup: Create owner
        $owner = User::factory()->create();

        // Action: Make POST request to create task
        $response = $this->postJson('/api/tasks', [
            'title' => 'Test Task',
            'description' => 'Test Description',
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);

        // Assertions: Check response and database
        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'task' => [
                        'id',
                        'title',
                        'description',
                        'owner_id',
                        'status',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Task created successfully.',
            ]);

        // Verify task was created in database
        $this->assertDatabaseHas('tasks', [
            'title' => 'Test Task',
            'description' => 'Test Description',
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);
    }

    /**
     * Test task creation with minimal required fields.
     * 
     * Scenario: Task can be created with only title and owner_id.
     */
    public function test_user_can_create_task_with_minimal_fields(): void
    {
        $owner = User::factory()->create();

        $response = $this->postJson('/api/tasks', [
            'title' => 'Minimal Task',
            'owner_id' => $owner->id,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Minimal Task',
            'owner_id' => $owner->id,
            'description' => null,
            'status' => 'pending', // Default status
        ]);
    }

    /**
     * Test task creation fails when title is missing.
     * 
     * Scenario: Validation fails when required field is missing.
     */
    public function test_task_creation_fails_when_title_is_missing(): void
    {
        $owner = User::factory()->create();

        $response = $this->postJson('/api/tasks', [
            'description' => 'Test Description',
            'owner_id' => $owner->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    /**
     * Test task creation fails when owner_id is missing.
     */
    public function test_task_creation_fails_when_owner_id_is_missing(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Test Task',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['owner_id']);
    }

    /**
     * Test task creation fails when owner does not exist.
     * 
     * Scenario: Validation fails when owner_id doesn't exist in database.
     */
    public function test_task_creation_fails_when_owner_does_not_exist(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Test Task',
            'owner_id' => 99999, // Non-existent user ID
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['owner_id']);
    }

    /**
     * Test task creation with different status values.
     */
    public function test_user_can_create_task_with_different_statuses(): void
    {
        $owner = User::factory()->create();

        $statuses = ['pending', 'in_progress', 'completed'];

        foreach ($statuses as $status) {
            $response = $this->postJson('/api/tasks', [
                'title' => "Task with status {$status}",
                'owner_id' => $owner->id,
                'status' => $status,
            ]);

            $response->assertStatus(201);

            $this->assertDatabaseHas('tasks', [
                'title' => "Task with status {$status}",
                'status' => $status,
            ]);
        }
    }

    /**
     * Test task creation fails with invalid status.
     */
    public function test_task_creation_fails_with_invalid_status(): void
    {
        $owner = User::factory()->create();

        $response = $this->postJson('/api/tasks', [
            'title' => 'Test Task',
            'owner_id' => $owner->id,
            'status' => 'invalid_status',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    /**
     * Test response includes task relationships.
     */
    public function test_response_includes_task_relationships(): void
    {
        $owner = User::factory()->create();

        $response = $this->postJson('/api/tasks', [
            'title' => 'Test Task',
            'owner_id' => $owner->id,
        ]);

        $response->assertStatus(201);
        $responseData = $response->json('data.task');
        
        $this->assertArrayHasKey('owner', $responseData);
        $this->assertEquals($owner->id, $responseData['owner']['id']);
    }
}

