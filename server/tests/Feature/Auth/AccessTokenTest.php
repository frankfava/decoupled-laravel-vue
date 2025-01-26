<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccessTokenTest extends TestCase
{
    use WithFaker;

    #[Test]
    public function user_with_correct_token_can_access_api_on_sanctum_api_gaurd()
    {
        $this->makeUserAndAuthenticateWithToken();

        $this->getJson(route('ping.auth'))->assertSeeText('pong');
    }

    #[Test]
    public function user_with_incorrect_token_cannot_access_api()
    {
        $token = $this->makeUser()->createToken('testToken');

        $token->plainTextToken = 'wrongToken';

        $this->withToken($token->plainTextToken);

        $this->getJson(route('ping.auth'))
            ->assertUnauthorized()
            ->assertDontSeeText('pong');
    }
}
