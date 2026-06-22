<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Fetch all bookings for the logged-in user ordered by newest
        $bookings = Booking::forUser($user->id)
            ->with('equipment')
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate stats
        $totalBookings = $bookings->count();
        $activeRentals = $bookings->where('status', 'active')->count();
        
        $totalSpent = $bookings->whereIn('status', ['paid', 'active', 'completed', 'returned'])
            ->sum('total_amount');

        return view('dashboard.index', compact('user', 'bookings', 'totalBookings', 'activeRentals', 'totalSpent'));
    }
}
