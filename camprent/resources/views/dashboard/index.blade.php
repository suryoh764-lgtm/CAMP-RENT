@extends('layouts.app')

@section('title', 'Dashboard Saya - CampRent Pro')

@section('content')
<section class="section">
    <div class="container">
        
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        <div class="dashboard-grid">
            
            <!-- Sidebar: User Info -->
            <div class="sidebar-card glass">
                <div class="profile-avatar">
                    {{ $user->initials }}
                </div>
                <h3 class="profile-name">{{ $user->name }}</h3>
                <p class="profile-email">{{ $user->email }}</p>
                
                <div style="border-top: 1px solid var(--border-color); padding-top: 20px; margin-bottom: 24px; font-size: 13px; color: var(--text-muted); display: flex; flex-direction: column; gap: 8px;">
                    <div><i class="fa-solid fa-phone"></i> {{ $user->phone }}</div>
                    <div><i class="fa-solid fa-location-dot"></i> {{ $user->city ?: 'Belum diisi' }}</div>
                    <div><i class="fa-solid fa-id-card"></i> KTP: {{ $user->ktp_number ?: 'Belum diverifikasi' }}</div>
                </div>

                <ul class="sidebar-menu">
                    <li><a href="{{ route('dashboard') }}" class="active"><i class="fa-solid fa-list-check"></i> Pesanan Saya</a></li>
                    <li><a href="{{ route('catalog.index') }}"><i class="fa-solid fa-plus"></i> Sewa Alat Baru</a></li>
                </ul>
            </div>

            <!-- Main Panel: Bookings -->
            <div>
                <h1 class="dashboard-title">Dashboard Pelanggan</h1>
                <p class="dashboard-desc">Kelola penyewaan perlengkapan, cek tagihan, dan pantau status barang Anda.</p>

                <!-- Stats Overview -->
                <div class="stats-grid">
                    <div class="stat-card glass">
                        <div class="stat-label">Total Booking</div>
                        <div class="stat-value" style="color: var(--color-secondary);">{{ $totalBookings }}</div>
                    </div>
                    <div class="stat-card glass">
                        <div class="stat-label">Penyewaan Aktif</div>
                        <div class="stat-value" style="color: var(--color-primary);">{{ $activeRentals }}</div>
                    </div>
                    <div class="stat-card glass">
                        <div class="stat-label">Total Pengeluaran</div>
                        <div class="stat-value" style="font-size: 22px; padding-top: 6px;">Rp {{ number_format($totalSpent, 0, ',', '.') }}</div>
                    </div>
                </div>

                <!-- Bookings History -->
                <h2 style="font-size: 22px; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">Riwayat Transaksi & Sewa</h2>
                
                @if($bookings->isEmpty())
                    <div class="glass" style="padding: 60px; border-radius: var(--radius-md); text-align: center;">
                        <div style="font-size: 40px; color: var(--text-muted); margin-bottom: 16px;"><i class="fa-solid fa-receipt"></i></div>
                        <h3>Belum Ada Riwayat Sewa</h3>
                        <p style="color: var(--text-muted); margin-top: 8px;">Jelajahi katalog alat dan buat pesanan pertama Anda.</p>
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary" style="margin-top: 20px;">Jelajah Katalog</a>
                    </div>
                @else
                    @foreach($bookings as $booking)
                        <div class="booking-item-card glass">
                            <div class="booking-item-header">
                                <span class="booking-code">{{ $booking->booking_code }}</span>
                                <span class="booking-status-badge badge-{{ $booking->status_color }}">{{ $booking->status_label }}</span>
                            </div>
                            <div class="booking-item-body">
                                <img src="{{ $booking->equipment->image_url }}" alt="{{ $booking->equipment->name }}" class="booking-item-thumb">
                                <div>
                                    <h4 class="booking-item-title">{{ $booking->equipment->name }}</h4>
                                    <span style="font-size: 13px; color: var(--text-muted);">Brand: {{ $booking->equipment->brand }} | Jumlah: {{ $booking->quantity }} unit</span>
                                </div>
                                <div class="booking-item-dates">
                                    <div><strong>Mulai:</strong> {{ $booking->start_date->format('d M Y') }}</div>
                                    <div><strong>Kembali:</strong> {{ $booking->end_date->format('d M Y') }}</div>
                                    <div style="font-size: 11px; margin-top: 4px; color: var(--color-secondary);">({{ $booking->duration_days }} Hari Sewa)</div>
                                </div>
                                <div>
                                    <div class="booking-item-total">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</div>
                                    @if($booking->status == 'pending')
                                        <div style="font-size: 11px; color: #fbbf24; margin-top: 4px;"><i class="fa-solid fa-hourglass-half"></i> Menunggu persetujuan admin</div>
                                    @elseif($booking->status == 'verified' || $booking->status == 'payment_pending')
                                        <div style="font-size: 11px; color: #fbbf24; margin-top: 4px;"><i class="fa-solid fa-credit-card"></i> Silakan transfer ke bank BCA: 123-456-7890</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        </div>
    </div>
</section>
@endsection
