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
            ->assertJsonStructure(['token', 'user' => ['id', 'first_name', 'email']]);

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
    public function authenticated_user_can_access_api()
    {
        $user = $this->makeUserAndAuthenticateWithToken();

        $this->getJson(route('ping.auth'))
            ->assertOk()
            ->assertSeeText('pong');
    }

    #[Test]
    public function get_the_authenticated_users_data()
    {
        $user = $this->makeUserAndAuthenticateWithToken();

        $this->getJson(route('user.self'))
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id]);
    }

    #[Test]
    public function authenticated_user_can_logout()
    {
        $user = $this->makeUserAndAuthenticateWithToken();

        $this->assertCount(1, $user->tokens);

        $this->deleteJson(route('logout'))
            ->assertNoContent();

        $this->assertCount(0, $user->fresh()->tokens);
    }

    #[Test]
    public function a_user_cannot_access_api_without_bearer_token()
    {
        $this->makeUserAndAuthenticateWithToken();

        $this->withoutToken();

        $this->getJson(route('ping.auth'))
            ->assertUnauthorized()
            ->assertDontSeeText('pong');
    }

    #[Test]
    public function user_cannot_access_api_with_inccorrect_token()
    {
        $user = $this->makeUserAndAuthenticateWithToken();

        $this->withToken('wrong-token');

        $this->getJson(route('ping.auth'))
            ->assertUnauthorized()
            ->assertDontSeeText('pong');
    }

    #[Test]
    public function a_user_can_access_api_using_encrypted_token()
    {
        $this->makeUserAndAuthenticateWithToken(encryptToken: true);

        $this->getJson(route('ping.auth'))
            ->assertOk()
            ->assertSeeText('pong');
    }

    #[Test]
    public function a_user_cannot_access_api_using_wrong_encrypted_token()
    {
        $this->makeUserAndAuthenticateWithToken(encryptToken: true);

        $this->withToken('wrong-token');

        $this->getJson(route('ping.auth'))
            ->assertUnauthorized()
            ->assertDontSeeText('pong');
    }

    #[Test]
    public function a_user_cannot_access_api_if_encrypted_is_sent_but_not_flagged()
    {
        $user = $this->makeUserAndAuthenticateWithToken(encryptToken: true);

        $this->withoutHeader('TOKEN-ENCRYPTED');

        $this->getJson(route('ping.auth'))
            ->assertUnauthorized()
            ->assertDontSeeText('pong');
    }
}
