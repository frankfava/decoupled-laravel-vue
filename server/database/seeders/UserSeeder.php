<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        User::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
        ])->createToken('seededToken');

        // Users
        foreach (range(1, 10) as $index) {
            User::factory()->create([
                'first_name' => ($fn = fake()->firstName),
                'last_name' => ($ln = fake()->lastName),
                'email' => 'user'.$index.'@'.env('APP_DOMAIN'),
            ]);
        }

        // Create Token
        User::all()->take(2)->each(function ($user) {
            $user->createToken('seededToken');
        });
    }
}
