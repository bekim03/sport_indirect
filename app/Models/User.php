<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'userRole',
        'email',
        'username',
        'password',
        'dob',
        'security_answers',
    ];

    protected $hidden = [
        'remember_token',
    ];

    public function hasRole($role)
    {
        return $this->userRole === $role;
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }
}