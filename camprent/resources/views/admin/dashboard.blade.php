@extends('layouts.app')

@section('title', 'Admin Panel - CampRent Pro')

@section('content')
<section class="section">
    <div class="container">
        
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        <h1 style="font-size: 36px; margin-bottom: 8px;"><i class="fa-solid fa-user-shield" style="color: var(--color-secondary);"></i> Panel Admin CampRent Pro</h1>
        <p style="color: var(--text-muted); margin-bottom: 40px;">Halaman manajemen pemesanan sewa, verifikasi pembayaran pelanggan, dan pengaturan status peralatan outdoor.</p>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card glass">
                <div class="stat-label">Total Penyewaan</div>
                <div class="stat-value" style="color: var(--color-secondary);">{{ $totalRentals }}</div>
            </div>
            <div class="stat-card glass">
                <div class="stat-label">Penyewaan Aktif</div>
                <div class="stat-value" style="color: var(--color-primary);">{{ $activeRentals }}</div>
            </div>
            <div class="stat-card glass">
                <div class="stat-label">Total Pendapatan</div>
                <div class="stat-value" style="font-size: 22px; padding-top: 6px;">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="stat-card glass">
                <div class="stat-label">Rata-Rata Rating Alat</div>
                <div class="stat-value" style="color: #f59e0b;">★ {{ number_format($averageRating, 2) }}</div>
            </div>
        </div>

        <!-- Bookings Management -->
        <div class="glass" style="padding: 24px; border-radius: var(--radius-md); overflow-x: auto;">
            <h2 style="font-size: 22px; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">Manajemen Pemesanan</h2>
            
            @if($bookings->isEmpty())
                <p style="color: var(--text-muted); font-size: 14px; text-align: center; padding: 40px 0;">Belum ada pesanan penyewaan yang dibuat.</p>
            @else
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color); color: #ffffff;">
                            <th style="padding: 12px 16px;">Kode Booking</th>
                            <th style="padding: 12px 16px;">Pelanggan</th>
                            <th style="padding: 12px 16px;">Alat (Qty)</th>
                            <th style="padding: 12px 16px;">Tanggal Sewa</th>
                            <th style="padding: 12px 16px;">Total</th>
                            <th style="padding: 12px 16px;">Status</th>
                            <th style="padding: 12px 16px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $booking)
                            <tr style="border-bottom: 1px solid var(--border-color); background: rgba(255,255,255,0.01);">
                                <td style="padding: 16px; font-family: monospace; font-weight: 700; color: #ffffff;">{{ $booking->booking_code }}</td>
                                <td style="padding: 16px;">
                                    <strong>{{ $booking->user->name }}</strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">{{ $booking->user->phone }}</div>
                                </td>
                                <td style="padding: 16px;">
                                    <strong>{{ $booking->equipment->name }}</strong>
                                    <div style="font-size: 12px; color: var(--color-primary);">{{ $booking->quantity }} unit</div>
                                </td>
                                <td style="padding: 16px; font-size: 12px; color: var(--text-muted);">
                                    {{ $booking->start_date->format('d M Y') }} - {{ $booking->end_date->format('d M Y') }}
                                    <div style="color: var(--color-secondary); font-size: 11px; margin-top: 2px;">({{ $booking->duration_days }} hari)</div>
                                </td>
                                <td style="padding: 16px; font-weight: 700; color: #ffffff;">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td style="padding: 16px;">
                                    <span class="booking-status-badge badge-{{ $booking->status_color }}">{{ $booking->status_label }}</span>
                                </td>
                                <td style="padding: 16px; text-align: right;">
                                    <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                        
                                        <!-- Actions Flow -->
                                        @if($booking->status == 'pending')
                                            <form action="{{ route('admin.bookings.update-status', $booking->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="verified">
                                                <button type="submit" class="btn btn-secondary btn-sm" style="color: #34d399; border-color: rgba(52, 211, 153, 0.3);"><i class="fa-solid fa-check"></i> Setujui</button>
                                            </form>
                                        @elseif($booking->status == 'verified' || $booking->status == 'payment_pending')
                                            <form action="{{ route('admin.bookings.update-status', $booking->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="paid">
                                                <button type="submit" class="btn btn-secondary btn-sm" style="color: #fbbf24; border-color: rgba(251, 191, 36, 0.3);"><i class="fa-solid fa-file-invoice-dollar"></i> Set Lunas</button>
                                            </form>
                                        @elseif($booking->status == 'paid')
                                            <form action="{{ route('admin.bookings.update-status', $booking->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-truck-ramp-box"></i> Serahkan Barang</button>
                                            </form>
                                        @elseif($booking->status == 'active' || $booking->status == 'return_reminder' || $booking->status == 'overdue')
                                            <form action="{{ route('admin.bookings.update-status', $booking->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-secondary btn-sm" style="color: #3b82f6; border-color: rgba(59, 130, 246, 0.3);"><i class="fa-solid fa-rotate-left"></i> Selesai Pengembalian</button>
                                            </form>
                                        @endif

                                        <!-- Cancel action (allowed for pending/verified) -->
                                        @if(in_array($booking->status, ['pending', 'verified', 'payment_pending']))
                                            <form action="{{ route('admin.bookings.update-status', $booking->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-ban"></i> Batal</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                
                <!-- Pagination links -->
                <div style="margin-top: 30px; display: flex; justify-content: center;">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>

    </div>
</section>
@endsection
