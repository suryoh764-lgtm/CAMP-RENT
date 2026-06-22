<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';

    protected $fillable = [
        'invoice_number','booking_id','user_id','invoice_type',
        'rental_subtotal','deposit_amount','insurance_amount',
        'late_fee','damage_charge','discount','tax_amount',
        'total_amount','amount_paid','amount_due',
        'currency','status','due_date','paid_at','notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'amount_paid'  => 'decimal:2',
        'amount_due'   => 'decimal:2',
        'due_date'     => 'date',
        'paid_at'      => 'datetime',
    ];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function user()    { return $this->belongsTo(User::class); }
}
