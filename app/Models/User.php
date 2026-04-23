<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'role',
        'email',
        'password',
        'pin',
        'avatar_color',
        'avatar_emoji',
        'birthday',
    ];

    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'birthday' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $user->enforceRoleConstraints();
        });

        static::creating(function (User $user): void {
            if ($user->pin !== null && ! self::looksHashed($user->pin)) {
                $user->pin = Hash::make($user->pin);
            }
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('pin') && $user->pin !== null && ! self::looksHashed($user->pin)) {
                $user->pin = Hash::make($user->pin);
            }
        });
    }

    public function verifyPin(string $plainPin): bool
    {
        if ($this->pin === null) {
            return false;
        }

        return Hash::check($plainPin, $this->pin);
    }

    private function enforceRoleConstraints(): void
    {
        $role = $this->role instanceof UserRole ? $this->role : UserRole::from($this->role);

        if ($role === UserRole::Adult && ($this->email === null || $this->password === null)) {
            throw new \InvalidArgumentException('Adults require email and password.');
        }

        if ($role === UserRole::Kid && ($this->email !== null || $this->password !== null)) {
            throw new \InvalidArgumentException('Kids cannot have email or password.');
        }

        if ($role === UserRole::System && ($this->email !== null || $this->password !== null || $this->pin !== null)) {
            throw new \InvalidArgumentException('System users cannot have email, password, or pin.');
        }
    }

    private static function looksHashed(string $value): bool
    {
        return str_starts_with($value, '$2y$') || str_starts_with($value, '$argon');
    }
}
