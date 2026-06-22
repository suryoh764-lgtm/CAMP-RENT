<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Equipment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Akses tidak sah.');
        }

        // Total stats
        $totalRentals = Booking::count();
        $activeRentals = Booking::where('status', 'active')->count();
        $totalRevenue = Booking::whereIn('status', ['paid', 'active', 'completed', 'returned'])->sum('total_amount');
        
        $averageRating = Equipment::avg('avg_rating') ?: 0.0;

        // Pending/recent bookings
        $bookings = Booking::with(['user', 'equipment'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.dashboard', compact('totalRentals', 'activeRentals', 'totalRevenue', 'averageRating', 'bookings'));
    }

    public function updateStatus(Request $request, $id)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Akses tidak sah.');
        }

        $request->validate([
            'status' => 'required|in:pending,verified,payment_pending,paid,active,returned,completed,cancelled'
        ]);

        $booking = Booking::findOrFail($id);
        $oldStatus = $booking->status;
        $newStatus = $request->status;

        $booking->status = $newStatus;

        // Date markers
        if ($newStatus === 'verified') {
            $booking->verified_at = now();
            $booking->verified_by = auth()->id();
        } elseif ($newStatus === 'paid') {
            $booking->paid_at = now();
        } elseif ($newStatus === 'active') {
            $booking->checked_out_at = now();
        } elseif ($newStatus === 'completed') {
            $booking->completed_at = now();
            $booking->checked_in_at = now();
            // Restore stock
            $booking->equipment->increment('stock_available', $booking->quantity);
        } elseif ($newStatus === 'cancelled') {
            $booking->cancelled_at = now();
            // Restore stock if it was previously reducing stock (all statuses except completed/cancelled already reduced it)
            if ($oldStatus !== 'completed' && $oldStatus !== 'cancelled') {
                $booking->equipment->increment('stock_available', $booking->quantity);
            }
        }

        $booking->save();

        return back()->with('success', 'Status Booking #' . $booking->booking_code . ' berhasil diubah menjadi ' . $booking->status_label);
    }
}
