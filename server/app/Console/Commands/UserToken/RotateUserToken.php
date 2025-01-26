<?php

namespace App\Console\Commands\UserToken;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;

class RotateUserToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:rotate {id? : Token ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate a Personal Access Token By ID.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tokenID = ($this->argument('id') === null) ? $this->ask('Token ID: ') : $this->argument('id');

        if (! $this->confirm('Are you sure you want to rotate this Access Token?')) {
            return;
        }

        $AccessToken = PersonalAccessToken::find($tokenID);
        if ($AccessToken) {
            $newToken = $AccessToken->tokenable->createToken(
                $AccessToken->name,
                $AccessToken->abilities
            );
            $AccessToken->delete();

            $this->info('Access Token rotated');
            $this->info('New Token Name: '.$newToken->accessToken->name);
            $this->info('New Token User: '.$newToken->accessToken->tokenable->name.' ('.$newToken->accessToken->tokenable->email.')');
            $this->info('New Token Abilities: '.implode(', ', $newToken->accessToken->abilities));
            $this->info('New Token Value: '.$newToken->plainTextToken);
        } else {
            $this->warn('Access Token with this ID does not exist.');
        }

        Artisan::call('token:list');
        $this->newLine();
        $this->line(Artisan::output());
    }
}
