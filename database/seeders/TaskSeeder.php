<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::create([
            'name' => 'User 1',
            'email' => 'user1@test.com',
            'password' => bcrypt('password'),
        ]);

        $user2 = User::create([
            'name' => 'User 2',
            'email' => 'user2@test.com',
            'password' => bcrypt('password'),
        ]);

        $user3 = User::create([
            'name' => 'User 3',
            'email' => 'user3@test.com',
            'password' => bcrypt('password'),
        ]);

        Task::create([
            'title' => 'Complete project documentation',
            'description' => 'Write comprehensive documentation for the project',
            'owner_id' => $user1->id,
            'status' => 'pending',
        ]);

        Task::create([
            'title' => 'Review code changes',
            'description' => 'Review and test all recent code changes',
            'owner_id' => $user1->id,
            'assigned_to' => $user2->id,
            'status' => 'in_progress',
        ]);

        Task::create([
            'title' => 'Fix bug in authentication',
            'description' => 'Fix the authentication bug reported by QA',
            'owner_id' => $user2->id,
            'status' => 'pending',
        ]);
    }
}

