<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    protected $manager;
    protected $user;
    protected $headers = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Seed users
        $this->manager = User::factory()->create([
            'role' => 'manager',
            'email' => 'manager@test.com',
            'password' => bcrypt('password123')
        ]);

        $this->user = User::factory()->create([
            'role' => 'user',
            'email' => 'user@test.com',
            'password' => bcrypt('password123')
        ]);

        // Get token for manager
        $token = $this->manager->createToken('api-token')->plainTextToken;
        $this->headers['Authorization'] = 'Bearer ' . $token;
        $this->headers['Accept'] = 'application/json';
    }

    /** @test */
    public function manager_can_create_task()
    {
        $data = [
            'title' => 'New Task',
            'description' => 'Task description',
            'due_date' => now()->addDays(5)->format('Y-n-j'),
            'assigned_user_id' => $this->user->id
        ];

        $response = $this->postJson('/api/tasks/create', $data, $this->headers);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'title', 'description', 'status', 'due_date']
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'New Task',
            'assigned_user_id' => $this->user->id
        ]);
    }

    /** @test */
    public function user_cannot_create_task()
    {
        $token = $this->user->createToken('api-token')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $token];

        $data = [
            'title' => 'Unauthorized Task',
            'assigned_user_id' => $this->user->id
        ];

        $response = $this->postJson('/api/tasks/create', $data, $headers);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_user_can_update_own_task_status_only()
    {
        $user = User::create([
            'name' => 'User1',
            'email' => 'user1@test.com',
            'password' => bcrypt('123456'),
            'role' => 'user'
        ]);

        $this->actingAs($user);

        // Create task manually
        $task = Task::create([
            'title' => 'Task 1',
            'description' => 'desc',
            'due_date' => now()->format('Y-n-j'),
            'assigned_user_id' => $user->id,
            'created_by' => $user->id,
            'status' => 'pending'
        ]);

        $response = $this->patchJson("/api/tasks/{$task->id}/updateStatus", [
            'status' => 'completed'
        ]);

        $response->assertStatus(200);
    }


    /** @test */
    public function test_user_cannot_update_other_users_task()
    {
        $user1 = User::create([
            'name' => 'User1',
            'email' => 'user1@test.com',
            'password' => bcrypt('123456'),
            'role' => 'user'
        ]);

        $user2 = User::create([
            'name' => 'User2',
            'email' => 'user2@test.com',
            'password' => bcrypt('123456'),
            'role' => 'user'
        ]);

        // Assigned to user1
        $task = Task::create([
            'title' => 'Task 1',
            'description' => 'desc',
            'due_date' => now()->format('Y-n-j'),
            'assigned_user_id' => $user1->id,
            'created_by' => $user1->id,
            'status' => 'pending'
        ]);

        $this->actingAs($user2);

        $response = $this->patchJson("/api/tasks/{$task->id}/updateStatus", [
            'status' => 'completed'
        ]);

        $response->assertStatus(403);
    }


    /** @test */
    public function test_manager_can_assign_task_to_user()
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'dsdss@test.com',
            'password' => bcrypt('123456'),
            'role' => 'manager'
        ]);

        $user = User::create([
            'name' => 'User',
            'email' => 'sfgfg@test.com',
            'password' => bcrypt('123456'),
            'role' => 'user'
        ]);

        $task = Task::create([
            'title' => 'Task A',
            'description' => 'desc',
            'due_date' => now()->format('Y-n-j'),
            'created_by' => $manager->id,
            'status' => 'pending'
        ]);

        $this->actingAs($manager);

        $response = $this->postJson("/api/tasks/{$task->id}/assign", [
            'assigned_user_id' => $user->id
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'assigned_user' => [
                            'id' => $user->id
                        ]
                ]
            ]);
    }


    /** @test */
    public function test_cannot_complete_task_if_dependencies_incomplete()
    {
        $manager = User::create([
            'name' => 'Manager',
            'email' => 'manager2@test.com',
            'password' => bcrypt('123456'),
            'role' => 'manager'
        ]);

        $this->actingAs($manager);

        // Dependency task (incomplete)
        $dep = Task::create([
            'title' => 'Dep',
            'description' => 'desc',
            'due_date' => now()->format('Y-n-j'),
            'created_by' => $manager->id,
            'status' => 'pending'
        ]);

        // Main task
        $task = Task::create([
            'title' => 'Main Task',
            'description' => 'desc',
            'due_date' => now()->format('Y-n-j'),
            'created_by' => $manager->id,
            'status' => 'pending'
        ]);

        // Add dependency manually
        $task->dependencies()->create([
            'depends_on_task_id' => $dep->id
        ]);

        $response = $this->patchJson("/api/tasks/{$task->id}/updateStatus", [
            'status' => 'completed'
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Task has dependencies incomplete!'
            ]);
    }
}
