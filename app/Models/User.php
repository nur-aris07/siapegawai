<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use \App\Models\Concerns\HasPublicId;

    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'whatsapp_number', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'activated_at' => 'datetime', 'suspended_at' => 'datetime'];
    }

    public function registrationRequest(): HasOne { return $this->hasOne(RegistrationRequest::class); }
    public function isAdmin(): bool { return in_array($this->role, ['operational_admin', 'superadmin'], true); }
}
