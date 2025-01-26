<?php

namespace App\Console\Commands\UserToken;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class CreateUserToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:create 
		{email? : User\'s email} 
		{tokenName? : Token Name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new Access Token for User';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = ($this->argument('email') === null) ? $this->ask('Email: ') : $this->argument('email');
        $tokenName = ($this->argument('tokenName') === null) ? $this->ask('Token Name: ') : $this->argument('tokenName');

        if (! $email || ! $tokenName) {
            $this->warn('User Email and Token Name MUST be defined.');

            return;
        }

        $user = User::whereEmail($email)->first();

        // Create
        $token = $user->createToken($tokenName);

        $this->info('Access Token created');
        $this->info('Token Name: '.$token->accessToken->name);
        $this->info('Token User: '.$token->accessToken->tokenable->name.' ('.$token->accessToken->tokenable->email.')');
        $this->info('Token Abilities: '.implode(', ', $token->accessToken->abilities));
        $this->info('Token Value: '.$token->plainTextToken);

        Artisan::call('token:list');
        $this->newLine();
        $this->line(Artisan::output());
    }
}
