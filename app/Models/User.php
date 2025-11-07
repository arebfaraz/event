<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'phone', 'role'];
    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime'];

    public function events()
    {
        return $this->hasMany(Event::class, 'created_by');
    }
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
    public function payments()
    {
        return $this->hasManyThrough(Payment::class, Booking::class);
    }
}