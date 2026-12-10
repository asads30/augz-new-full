<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = ['name', 'email', 'password', 'role', 'tg_user_id'];

    protected $hidden = ['password', 'remember_token'];

    public function isAdmin(): bool
    {
        return ($this->role ?? 'admin') === 'admin';
    }

    /** Администратор реестра (или общий админ). Роль registry отдельна от ролей магазина. */
    public function canRegistry(): bool
    {
        return in_array($this->role ?? 'admin', ['admin', 'registry'], true);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
