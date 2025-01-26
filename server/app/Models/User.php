<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    const LOGIN_TOKEN_NAME = 'AppToken';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'name',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_name' => 'string',
            'last_name' => 'string',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function booted()
    {
        static::creating(function (User $user) {
            // If we try to create a user without a password, generate a random one.
            if (empty($user->password)) {
                $user->password = bcrypt(Str::random(32));
            }
        });
    }

    public function name(): Attribute
    {
        return Attribute::make(get: fn () => implode(' ', array_filter([$this->first_name, $this->last_name])));
    }

    /** Can the authenticated user update this user (uses Policy) */
    public function canEdit(): Attribute
    {
        return Attribute::make(get: fn () => auth()->check() ? auth()->user()->can('update', $this) : null);
    }

    public function createLoginToken(): NewAccessToken
    {
        $this->tokens()->where('name', self::LOGIN_TOKEN_NAME)->delete();

        $token = $this->createToken(self::LOGIN_TOKEN_NAME);

        return $token;
    }
}
