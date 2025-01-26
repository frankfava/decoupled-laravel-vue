<?php

namespace App\Console\Commands\UserToken;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeUserToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:revoke {id? : Token ID} {--A|all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete a user\'s Access Token by Id';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('all')) {
            if (! $this->confirm('Are you sure you revoke all Access Tokens?')) {
                return;
            }

            PersonalAccessToken::whereTokenableType(User::class)->delete();
            $this->info('Revoked all tokens');
        }
        // Specific
        else {

            $tokenID = ($this->argument('id') === null) ? $this->ask('Token ID: ') : $this->argument('id');

            if (! $this->confirm('Are you sure you want to the user\'s Access Token with the ID: "'.$tokenID.'"?')) {
                return;
            }

            $AccessToken = PersonalAccessToken::whereTokenableType(User::class)->whereID($tokenID)->first();
            if ($AccessToken) {
                $AccessToken->delete();
                $this->info('Deleted token: '.$tokenID);
            } else {
                $this->warn('Token with this ID does not exist.');
            }
        }

        Artisan::call('token:list');
        $this->newLine();
        $this->line(Artisan::output());
    }
}
