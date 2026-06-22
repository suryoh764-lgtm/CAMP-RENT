<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'equipment_id' => 'required|exists:equipment,id',
            'quantity' => 'required|integer|min:1',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        $equipment = Equipment::findOrFail($request->equipment_id);

        if ($equipment->stock_available < $request->quantity) {
            return back()->withErrors([
                'quantity' => 'Stok tidak mencukupi untuk jumlah yang Anda minta.',
            ]);
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $durationDays = $startDate->diffInDays($endDate);

        if ($durationDays <= 0) {
            $durationDays = 1;
        }

        $pricePerDay = $equipment->price_per_day;
        $rentalCost = $pricePerDay * $durationDays * $request->quantity;
        
        // Deposit is required per item
        $depositAmount = $equipment->deposit_amount * $request->quantity;
        
        // Optional insurance (fixed 10,000 IDR per day)
        $insuranceOpted = $request->has('insurance') ? 1 : 0;
        $insuranceAmount = $insuranceOpted ? (10000 * $durationDays * $request->quantity) : 0;

        $subtotal = $rentalCost + $depositAmount + $insuranceAmount;
        $totalAmount = $subtotal;
        
        // Generate booking code: ORD-YYYY-XXXX (capital letters and numbers)
        $bookingCode = 'ORD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        // Create booking
        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => auth()->id(),
            'equipment_id' => $equipment->id,
            'quantity' => $request->quantity,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'duration_days' => $durationDays,
            'price_per_day' => $pricePerDay,
            'rental_cost' => $rentalCost,
            'deposit_amount' => $depositAmount,
            'insurance_amount' => $insuranceAmount,
            'insurance_opted' => $insuranceOpted,
            'subtotal' => $subtotal,
            'total_amount' => $totalAmount,
            'status' => 'pending',
        ]);

        // Reduce available stock
        $equipment->decrement('stock_available', $request->quantity);

        return redirect()->route('dashboard')->with('success', 'Booking #' . $bookingCode . ' berhasil dibuat! Silakan tunggu verifikasi admin.');
    }
}
