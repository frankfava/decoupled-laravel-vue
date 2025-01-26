<?php

namespace App\Console\Commands\UserToken;

use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

class ListUserTokens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:list';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all Access Tokens';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tokens = PersonalAccessToken::whereTokenableType(User::class)->get();

        if ($tokens->count() === 0) {
            $this->info('There are no Tokens to show.');

            return;
        }

        $headers = ['ID', 'Name', 'Abilities', 'User'];
        $rows = $tokens->map(function ($token) {
            return [
                $token->id,
                $token->name,
                implode(', ', $token->abilities),
                $token->tokenable->name.' ('.$token->tokenable->email.')',
            ];
        });

        $this->table($headers, $rows);
    }
}
