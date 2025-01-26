<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    #[Test]
    public function can_register_user()
    {
        $this->postJson(route('register'), [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'johndoe@example.com',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'first_name', 'email']]);

        $this->assertDatabaseHas((new User)->getTable(), [
            'email' => 'johndoe@example.com',
        ]);
    }

    #[Test]
    public function cannot_register_user_with_missing_fields()
    {
        $this->postJson(route('register'), [
            'email' => 'johndoe@example.com',
            'password' => 'StrongPass1!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'password']);
    }
}
