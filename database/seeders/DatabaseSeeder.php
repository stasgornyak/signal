<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $users = User::factory(4)->create();

        foreach ($users as $user) {
            Message::factory(3)->create([
                'sender_id' => $testUser->id,
                'receiver_id' => $user->id,
            ]);

            Message::factory(3)->create([
                'sender_id' => $user->id,
                'receiver_id' => $testUser->id,
            ]);
        }
    }
}
