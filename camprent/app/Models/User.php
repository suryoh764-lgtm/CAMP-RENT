<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'name','email','phone','password_hash','role',
        'avatar','ktp_number','ktp_image','address',
        'city','postal_code','is_verified','is_active',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'is_verified'       => 'boolean',
        'is_active'         => 'boolean',
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
    ];

    // Use password_hash column instead of default 'password'
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function isAdmin()
    {
        return in_array($this->role, ['admin', 'superadmin']);
    }

    public function isWarehouse()
    {
        return $this->role === 'warehouse';
    }

    public function isFinance()
    {
        return $this->role === 'finance';
    }

    public function getInitialsAttribute()
    {
        $words = explode(' ', $this->name);
        $initials = array_map(fn($w) => strtoupper($w[0]), array_slice($words, 0, 2));
        return implode('', $initials);
    }

    public function getRoleLabelAttribute()
    {
        $labels = [
            'customer'   => 'Pelanggan',
            'admin'      => 'Admin',
            'warehouse'  => 'Gudang',
            'finance'    => 'Keuangan',
            'superadmin' => 'Super Admin',
        ];
        return $labels[$this->role] ?? $this->role;
    }
}
