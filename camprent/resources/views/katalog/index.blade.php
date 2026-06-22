@extends('layouts.app')

@section('title', 'Katalog Perlengkapan Camping - CampRent Pro')

@section('content')
<section class="section">
    <div class="container">
        <h1 style="font-size: 36px; margin-bottom: 8px;"><i class="fa-solid fa-compass"></i> Eksplorasi Katalog</h1>
        <p style="color: var(--text-muted); margin-bottom: 40px;">Pilih dan sewa peralatan petualangan terbaik Anda dengan jaminan kebersihan dan kualitas prima.</p>

        <!-- Search and Filter Bar -->
        <div class="glass" style="padding: 24px; border-radius: var(--radius-md); margin-bottom: 40px;">
            <form action="{{ route('catalog.index') }}" method="GET" style="display: grid; grid-template-columns: 1fr auto auto; gap: 16px; align-items: center;">
                
                <!-- Search Input -->
                <div class="form-group" style="margin-bottom: 0; position: relative;">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama tenda, brand, atau deskripsi..." value="{{ request('search') }}" style="padding-left: 45px;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                </div>

                <!-- Category Dropdown -->
                <div class="form-group" style="margin-bottom: 0;">
                    <select name="category" class="form-control" style="min-width: 200px;">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit and Clear buttons -->
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
                    @if(request('search') || request('category'))
                        <a href="{{ route('catalog.index') }}" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Equipment Grid -->
        @if($equipment->isEmpty())
            <div class="glass" style="padding: 60px; border-radius: var(--radius-md); text-align: center;">
                <div style="font-size: 48px; color: var(--text-muted); margin-bottom: 20px;"><i class="fa-regular fa-folder-open"></i></div>
                <h3>Peralatan Tidak Ditemukan</h3>
                <p style="color: var(--text-muted); margin-top: 8px;">Cobalah mengganti kata kunci pencarian atau memilih kategori yang berbeda.</p>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary" style="margin-top: 24px;">Lihat Semua Alat</a>
            </div>
        @else
            <div class="equipment-grid">
                @foreach($equipment as $item)
                    <div class="equipment-card glass glass-hover">
                        <div class="equipment-img-wrapper">
                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}">
                            <span class="equipment-badge {{ $item->stock_status }}">{{ $item->stock_status }}</span>
                        </div>
                        <div class="equipment-info">
                            <span class="equipment-brand">{{ $item->brand }}</span>
                            <h3 class="equipment-title">{{ $item->name }}</h3>
                            
                            <div class="equipment-rating">
                                <span class="stars">
                                    {!! str_replace(['★', '½', '☆'], ['<i class="fa-solid fa-star"></i>', '<i class="fa-solid fa-star-half-stroke"></i>', '<i class="fa-regular fa-star"></i>'], $item->rating_stars) !!}
                                </span>
                                <span class="rating-num">({{ $item->avg_rating }})</span>
                            </div>
                            
                            <div class="equipment-footer">
                                <div class="price-box">
                                    <span class="price-label">Harga Sewa</span>
                                    <span class="price-value">{{ $item->formatted_price }}<span class="price-unit">/hari</span></span>
                                </div>
                                <a href="{{ route('catalog.show', $item->id) }}" class="btn btn-primary btn-sm">Sewa Sekarang <i class="fa-solid fa-cart-shopping"></i></a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Custom Pagination -->
            <div style="margin-top: 40px; display: flex; justify-content: center; gap: 8px;">
                @if ($equipment->onFirstPage())
                    <span class="btn btn-secondary btn-sm" style="opacity: 0.5; cursor: not-allowed;"><i class="fa-solid fa-chevron-left"></i> Sebelum</span>
                @else
                    <a href="{{ $equipment->previousPageUrl() }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-chevron-left"></i> Sebelum</a>
                @endif

                <span class="btn btn-primary btn-sm" style="pointer-events: none;">Halaman {{ $equipment->currentPage() }} dari {{ $equipment->lastPage() }}</span>

                @if ($equipment->hasMorePages())
                    <a href="{{ $equipment->nextPageUrl() }}" class="btn btn-secondary btn-sm">Berikut <i class="fa-solid fa-chevron-right"></i></a>
                @else
                    <span class="btn btn-secondary btn-sm" style="opacity: 0.5; cursor: not-allowed;">Berikut <i class="fa-solid fa-chevron-right"></i></span>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
