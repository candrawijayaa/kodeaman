<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * MODUL 1: User Model
 * 
 * MASALAH:
 * 1. Shallow model - hanya getter/setter, tidak ada business logic
 * 2. Tidak ada konsep lockout
 * 3. Tidak ada method untuk enforce security rules
 * 4. Semua field bisa diubah bebas (mass assignment)
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    // MASALAH: Semua field fillable, tidak ada protection
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'locked_until' => 'datetime',
    ];
    
    // MASALAH: Tidak ada method untuk:
    // - attemptLogin()
    // - lockAccount()
    // - isLocked()
    // - canAttemptLogin()
    
    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function canAttemptLogin(): bool
    {
        return !$this->isLocked();
    }

    public function lockAccount(int $minutes = 15): void
    {
        $this->locked_until = now()->addMinutes($minutes);
        $this->save();
    }

    public function attemptLogin(string $password): bool
    {
        if (!$this->canAttemptLogin()) {
            return false;
        }

        if (\Hash::check($password, $this->password)) {
            $this->failed_login_attempts = 0;
            $this->locked_until = null;
            $this->save();
            return true;
        }

        $this->failed_login_attempts++;
        if ($this->failed_login_attempts >= 5) {
            $this->lockAccount();
        } else {
            $this->save();
        }

        return false;
    }
    
    // Model ini hanya data container, tidak ada domain logic
}
