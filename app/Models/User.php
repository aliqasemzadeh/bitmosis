<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'first_name',
    'last_name',
    'mobile',
    'email',
    'password',
    'bale_id',
    'notify_sms',
    'notify_bale',
    'national_code',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_sms' => 'boolean',
            'notify_bale' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $name = trim((string) ($this->name ?: trim(($this->first_name ?? '').' '.($this->last_name ?? ''))));

        return Str::of($name)
            ->explode(' ')
            ->filter()
            ->map(fn (string $part) => Str::of($part)->substr(0, 1))
            ->implode('');
    }

    public function isBaleLinked(): bool
    {
        return filled($this->bale_id);
    }
}
