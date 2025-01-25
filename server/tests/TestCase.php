<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, WithFaker;

    protected bool $usingLiveDb = false;

    /** Decode Response */
    protected function content($response, $asArray = true)
    {
        return json_decode($response->content(), (bool) $asArray) ?? $response->content();
    }

    /** Get Original Response  */
    protected function original(\Illuminate\Testing\TestResponse $response)
    {
        $original = $response->original;

        return ($original instanceof JsonResource) ? $original->resource : $original;
    }

    protected function useLiveDB()
    {
        DB::purge(config('database.default'));

        config(['database.connections.sqlite.database' => database_path('database.sqlite')]);

        DB::setDefaultConnection(config('database.default'));

        $this->usingLiveDb = true;
    }

    /**
     * Make a User
     *
     * @return \App\Models\User
     */
    protected function makeUser(...$args)
    {
        $user = User::factory()->create($args);

        return $user;
    }

    /**
     * Make and authenticate User
     *
     * @return \App\Models\User
     */
    protected function makeUserAndAuthenticate(...$args)
    {
        // Set the guard
        $guard = null;
        if (isset($args['guard'])) {
            $guard = $args['guard'];
            unset($args['guard']);
        }

        // Create a Token in Database
        $createToken = true;
        if (isset($args['createToken'])) {
            $createToken = (bool) $args['createToken'];
            unset($args['createToken']);
        }

        // Set Abilities for Token
        $abilities = [];
        if (isset($args['abilities'])) {
            $abilities = $args['abilities'];
            unset($args['abilities']);
        }

        // Make the user
        $user = $this->makeUser(...$args);

        if ($createToken) {
            $token = $user->createToken('AppToken', $abilities)->plainTextToken;
            $user->withAccessToken($token);
        }
        $this->actingAs($user, $guard ?? 'api');

        return $user;
    }

    /**
     * Authenticate User with Mock Sanctum Token
     *
     * @return \App\Models\User
     */
    protected function sanctumMock(User $user, $abilities = [])
    {
        Sanctum::actingAs($user, $abilities, 'api');

        return $user;
    }
}
