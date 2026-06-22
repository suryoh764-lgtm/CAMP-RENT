@extends('layouts.app')

@section('title', $item->name . ' - CampRent Pro')

@section('content')
<section class="section">
    <div class="container">
        
        <!-- Breadcrumb & Back -->
        <div style="margin-bottom: 24px;">
            <a href="{{ route('catalog.index') }}" style="color: var(--text-muted); font-size: 14px;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog</a>
        </div>

        <div class="detail-grid">
            
            <!-- Left Side: Gallery & Info -->
            <div>
                <div class="gallery-container">
                    <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="gallery-main">
                </div>

                <h1 style="font-size: 32px; margin-bottom: 8px;">{{ $item->name }}</h1>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 24px;">
                    <span class="btn btn-secondary btn-sm" style="pointer-events: none; border-color: var(--color-primary); color: var(--color-primary);">{{ $item->brand }}</span>
                    <span class="btn btn-secondary btn-sm" style="pointer-events: none;">Kategori: {{ $item->category->name }}</span>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 14px;">
                        <span class="stars" style="color: #f59e0b;">
                            {!! str_replace(['★', '½', '☆'], ['<i class="fa-solid fa-star"></i>', '<i class="fa-solid fa-star-half-stroke"></i>', '<i class="fa-regular fa-star"></i>'], $item->rating_stars) !!}
                        </span>
                        <span class="rating-num">({{ $item->avg_rating }})</span>
                    </div>
                </div>

                <!-- Description -->
                <div class="glass" style="padding: 24px; border-radius: var(--radius-md); margin-bottom: 30px;">
                    <h3 style="margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Deskripsi</h3>
                    <p style="color: var(--text-muted); font-size: 14px; line-height: 1.8;">{{ $item->description }}</p>
                </div>

                <!-- Specifications -->
                @if($item->specifications && is_array($item->specifications))
                    <div class="glass" style="padding: 24px; border-radius: var(--radius-md); margin-bottom: 30px;">
                        <h3 style="margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Spesifikasi Detail</h3>
                        <table class="specs-table">
                            @foreach($item->specifications as $key => $value)
                                <tr>
                                    <td>{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                    <td style="color: #ffffff;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif

                <!-- Reviews Section -->
                <div class="glass" style="padding: 24px; border-radius: var(--radius-md);">
                    <h3 style="margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Ulasan Pengguna ({{ $item->reviews->count() }})</h3>
                    @if($item->reviews->isEmpty())
                        <p style="color: var(--text-muted); font-size: 14px; text-align: center; padding: 20px 0;">Belum ada ulasan untuk perlengkapan ini.</p>
                    @else
                        @foreach($item->reviews as $review)
                            <div style="border-bottom: 1px solid var(--border-color); padding: 16px 0; margin-bottom: 16px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span style="font-weight: 600; font-size: 14px;"><i class="fa-solid fa-circle-user" style="color: var(--color-secondary);"></i> {{ $review->user->name }}</span>
                                    <span style="font-size: 12px; color: var(--text-muted);">{{ $review->created_at->format('d M Y') }}</span>
                                </div>
                                <div class="stars" style="color: #f59e0b; font-size: 12px; margin-bottom: 8px;">
                                    {!! str_repeat('<i class="fa-solid fa-star"></i>', $review->rating) !!}{!! str_repeat('<i class="fa-regular fa-star"></i>', 5 - $review->rating) !!}
                                </div>
                                <h4 style="font-size: 14px; margin-bottom: 4px; color: #ffffff;">{{ $review->title }}</h4>
                                <p style="color: var(--text-muted); font-size: 13px;">{{ $review->comment }}</p>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Right Side: Booking Form -->
            <div>
                <div class="booking-card glass">
                    <h3 class="booking-title">Informasi Sewa</h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px;">
                        <div style="display: flex; justify-content: space-between; font-size: 14px;">
                            <span style="color: var(--text-muted);">Harga Sewa:</span>
                            <span style="font-weight: 700; color: #ffffff;">{{ $item->formatted_price }}<span style="font-size: 11px; font-weight: normal; color: var(--text-muted);">/hari</span></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 14px;">
                            <span style="color: var(--text-muted);">Jaminan Deposit:</span>
                            <span style="font-weight: 700; color: #ffffff;">Rp {{ number_format($item->deposit_amount, 0, ',', '.') }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 14px;">
                            <span style="color: var(--text-muted);">Ketersediaan Alat:</span>
                            <span class="booking-status-badge badge-{{ $item->stock_status === 'tersedia' ? 'success' : ($item->stock_status === 'terbatas' ? 'warning' : 'danger') }}" style="font-size: 10px;">
                                {{ $item->stock_available }} Unit ({{ $item->stock_status }})
                            </span>
                        </div>
                    </div>

                    @auth
                        @if($item->stock_available <= 0)
                            <div class="alert alert-danger" style="font-size: 13px;">
                                <i class="fa-solid fa-circle-info"></i> Maaf, saat ini perlengkapan sedang disewa habis. Silakan periksa kembali nanti.
                            </div>
                        @else
                            <form id="booking-form" action="{{ route('booking.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="equipment_id" value="{{ $item->id }}">
                                
                                <div class="form-group">
                                    <label for="start_date">Tanggal Mulai</label>
                                    <input type="date" id="start_date" name="start_date" class="form-control" required min="{{ date('Y-m-d') }}">
                                </div>

                                <div class="form-group">
                                    <label for="end_date">Tanggal Pengembalian</label>
                                    <input type="date" id="end_date" name="end_date" class="form-control" required min="{{ date('Y-m-d', strtotime('+1 day')) }}">
                                </div>

                                <div class="form-group">
                                    <label for="quantity">Jumlah Alat</label>
                                    <input type="number" id="quantity" name="quantity" class="form-control" required min="1" max="{{ $item->stock_available }}" value="1">
                                </div>

                                <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" id="insurance" name="insurance" style="width: 18px; height: 18px; cursor: pointer;">
                                    <label for="insurance" style="margin-bottom: 0; cursor: pointer;">Tambahkan Proteksi Asuransi Alat (Rp 10.000 / hari)</label>
                                </div>

                                <!-- Dynamic calculations summary -->
                                <div id="calc-summary" style="margin-top: 24px; padding-top: 16px; border-top: 1px dashed var(--border-color); display: none;">
                                    <div class="summary-row">
                                        <span>Durasi Sewa:</span>
                                        <span id="summary-duration">0 Hari</span>
                                    </div>
                                    <div class="summary-row">
                                        <span>Biaya Rental:</span>
                                        <span id="summary-cost">Rp 0</span>
                                    </div>
                                    <div class="summary-row">
                                        <span>Jaminan Deposit:</span>
                                        <span id="summary-deposit">Rp 0</span>
                                    </div>
                                    <div class="summary-row" id="insurance-row" style="display: none;">
                                        <span>Biaya Proteksi:</span>
                                        <span id="summary-insurance">Rp 0</span>
                                    </div>
                                    <div class="summary-row total">
                                        <span>Total Tagihan:</span>
                                        <span id="summary-total">Rp 0</span>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px; padding: 12px;"><i class="fa-solid fa-calendar-check"></i> Pesan Sekarang</button>
                            </form>
                        @endif
                    @else
                        <div class="alert alert-danger" style="font-size: 13px;">
                            <i class="fa-solid fa-lock"></i> Silakan masuk atau mendaftar terlebih dahulu untuk melakukan booking.
                        </div>
                        <a href="{{ route('login') }}" class="btn btn-primary" style="width: 100%; text-align: center;"><i class="fa-solid fa-right-to-bracket"></i> Masuk Sekarang</a>
                    @endauth
                </div>
            </div>
            
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        const quantityInput = document.getElementById('quantity');
        const insuranceInput = document.getElementById('insurance');
        const calcSummary = document.getElementById('calc-summary');
        
        const pricePerDay = {{ $item->price_per_day }};
        const depositPerUnit = {{ $item->deposit_amount }};

        function calculateCost() {
            const startVal = startDateInput.value;
            const endVal = endDateInput.value;
            const quantity = parseInt(quantityInput.value) || 0;
            const insuranceOpted = insuranceInput ? insuranceInput.checked : false;

            if (!startVal || !endVal || quantity <= 0) {
                calcSummary.style.display = 'none';
                return;
            }

            const start = new Date(startVal);
            const end = new Date(endVal);
            const diffTime = end - start;
            let durationDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (durationDays <= 0) {
                durationDays = 0;
            }

            if (durationDays > 0) {
                const rentalCost = pricePerDay * durationDays * quantity;
                const depositAmount = depositPerUnit * quantity;
                const insuranceAmount = insuranceOpted ? (10000 * durationDays * quantity) : 0;
                const totalAmount = rentalCost + depositAmount + insuranceAmount;

                document.getElementById('summary-duration').textContent = durationDays + ' Hari';
                document.getElementById('summary-cost').textContent = 'Rp ' + rentalCost.toLocaleString('id-ID');
                document.getElementById('summary-deposit').textContent = 'Rp ' + depositAmount.toLocaleString('id-ID');
                
                if (insuranceOpted) {
                    document.getElementById('insurance-row').style.display = 'flex';
                    document.getElementById('summary-insurance').textContent = 'Rp ' + insuranceAmount.toLocaleString('id-ID');
                } else {
                    document.getElementById('insurance-row').style.display = 'none';
                }

                document.getElementById('summary-total').textContent = 'Rp ' + totalAmount.toLocaleString('id-ID');
                calcSummary.style.display = 'block';
            } else {
                calcSummary.style.display = 'none';
            }
        }

        if (startDateInput && endDateInput) {
            startDateInput.addEventListener('change', function() {
                endDateInput.min = this.value;
                calculateCost();
            });
            endDateInput.addEventListener('change', calculateCost);
            quantityInput.addEventListener('input', calculateCost);
            if (insuranceInput) {
                insuranceInput.addEventListener('change', calculateCost);
            }
        }
    });
</script>
@endsection
