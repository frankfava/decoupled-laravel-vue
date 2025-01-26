<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Factories\UserFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    #[Test]
    public function a_user_can_authenticate_using_their_email_and_password()
    {
        $user = User::factory()->create();

        $this->postJson(route('login'), [
            'email' => $user->email,
            'password' => UserFactory::$defaultPassword,
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertAuthenticated();
    }

    #[Test]
    public function a_user_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    #[Test]
    public function test_that_an_authenticated_user_can_access_api()
    {
        $user = $this->makeUserAndAuthenticate();

        $this->getJson(route('ping.auth'))
            ->assertOk()
            ->assertSeeText('pong');

    }

    #[Test]
    public function get_the_authenticated_users_data()
    {
        $user = $this->makeUserAndAuthenticate();

        $this->getJson(route('user.self'))
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id]);
    }

    #[Test]
    public function authenticated_user_can_update_their_token()
    {
        $user = $this->makeUserAndAuthenticate();

        $currentToken = $user->currentAccessToken();

        $this->getJson(route('user.self'))
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id]);

        $this->assertNotEquals($currentToken, $user->fresh()->currentAccessToken());
    }

    #[Test]
    public function authenticated_user_can_logout()
    {
        $user = $this->makeUserAndAuthenticate();

        $this->assertCount(1, $user->tokens);

        $this->deleteJson(route('logout'))
            ->assertOk();

        $this->assertCount(0, $user->fresh()->tokens);
    }
}
