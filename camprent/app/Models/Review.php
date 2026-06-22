<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'reviews';

    // Disable default Laravel timestamps as reviews table has only created_at
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'equipment_id',
        'booking_id',
        'rating',
        'title',
        'comment',
        'is_verified',
        'is_visible',
        'created_at'
    ];

    protected $casts = [
        'rating'      => 'integer',
        'is_verified' => 'boolean',
        'is_visible'  => 'boolean',
        'created_at'  => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
