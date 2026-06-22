<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'booking_code','user_id','equipment_id','quantity',
        'start_date','end_date','duration_days',
        'price_per_day','rental_cost','deposit_amount',
        'insurance_amount','insurance_opted','subtotal',
        'late_fee','damage_charge','discount','total_amount',
        'deposit_refund','final_balance','status',
        'cancellation_reason','admin_notes','customer_notes',
        'verified_by','verified_at','paid_at',
        'checked_out_at','checked_in_at','completed_at','cancelled_at',
    ];

    protected $casts = [
        'start_date'       => 'date',
        'end_date'         => 'date',
        'verified_at'      => 'datetime',
        'paid_at'          => 'datetime',
        'checked_out_at'   => 'datetime',
        'checked_in_at'    => 'datetime',
        'completed_at'     => 'datetime',
        'cancelled_at'     => 'datetime',
        'total_amount'     => 'decimal:2',
        'rental_cost'      => 'decimal:2',
        'deposit_amount'   => 'decimal:2',
        'insurance_opted'  => 'boolean',
    ];

    public function user()     { return $this->belongsTo(User::class); }
    public function equipment(){ return $this->belongsTo(Equipment::class); }
    public function invoice()  { return $this->hasOne(Invoice::class); }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending'         => 'Menunggu Verifikasi',
            'verified'        => 'Terverifikasi',
            'payment_pending' => 'Menunggu Pembayaran',
            'paid'            => 'Lunas',
            'active'          => 'Sedang Dipinjam',
            'return_reminder' => 'Segera Kembalikan',
            'overdue'         => 'Terlambat',
            'returned'        => 'Dikembalikan',
            'completed'       => 'Selesai',
            'cancelled'       => 'Dibatalkan',
            'disputed'        => 'Sengketa',
        ];
        return $labels[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'pending'         => 'warning',
            'verified'        => 'info',
            'payment_pending' => 'warning',
            'paid'            => 'success',
            'active'          => 'primary',
            'return_reminder' => 'warning',
            'overdue'         => 'danger',
            'returned'        => 'secondary',
            'completed'       => 'success',
            'cancelled'       => 'danger',
        ];
        return $colors[$this->status] ?? 'secondary';
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active','paid','verified','payment_pending']);
    }
}
