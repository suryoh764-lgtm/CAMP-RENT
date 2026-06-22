@extends('layouts.app')

@section('title', 'CampRent Pro - Premium Camping Gear Rental')

@section('content')
    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <h1 class="hero-title">Petualangan Premium Dimulai Di Sini.</h1>
                <p class="hero-subtitle">Sewa peralatan camping kelas dunia dengan mudah. Berkualitas, bersih, dan siap menemani petualangan Anda menjelajahi keindahan alam.</p>
                <div style="display: flex; gap: 16px;">
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-lg"><i class="fa-solid fa-compass"></i> Mulai Jelajah</a>
                    <a href="#how-it-works" class="btn btn-secondary btn-lg">Cara Penyewaan</a>
                </div>
            </div>
            <div class="hero-img-container">
                <img src="{{ asset('uploads/hero.jpg') }}" alt="Camping Premium" class="hero-img" onerror="this.src='https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=800&auto=format&fit=crop&q=80'">
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="section">
        <div class="container">
            <h2 class="section-title">Kategori Perlengkapan</h2>
            <p class="section-subtitle">Pilih kategori peralatan yang Anda butuhkan untuk petualangan berikutnya</p>
            
            <div class="category-grid">
                @foreach($categories as $category)
                    <a href="{{ route('catalog.index', ['category' => $category->id]) }}" class="category-card glass glass-hover">
                        <span class="category-icon">
                            @if($category->icon == 'fa-campground') <i class="fa-solid fa-campground"></i>
                            @elseif($category->icon == 'fa-bed') <i class="fa-solid fa-bed"></i>
                            @elseif($category->icon == 'fa-fire-burner') <i class="fa-solid fa-fire-burner"></i>
                            @elseif($category->icon == 'fa-hiking') <i class="fa-solid fa-person-hiking"></i>
                            @elseif($category->icon == 'fa-mattress-pillow') <i class="fa-solid fa-rug"></i>
                            @else <i class="fa-solid fa-toolbox"></i>
                            @endif
                        </span>
                        <span class="category-name">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Featured Equipment Section -->
    <section class="section" style="background-color: var(--bg-secondary);">
        <div class="container">
            <h2 class="section-title">Rekomendasi Terpopuler</h2>
            <p class="section-subtitle">Perlengkapan camping dengan ulasan terbaik dari para petualang</p>
            
            <div class="equipment-grid">
                @foreach($featuredEquipment as $item)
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
                                <a href="{{ route('catalog.show', $item->id) }}" class="btn btn-primary btn-sm">Detail <i class="fa-solid fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="section">
        <div class="container">
            <h2 class="section-title">Cara Penyewaan Mudah</h2>
            <p class="section-subtitle">Ikuti langkah sederhana ini untuk mendapatkan alat camping terbaik Anda</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; text-align: center; margin-top: 40px;">
                <div class="glass" style="padding: 40px 30px; border-radius: var(--radius-md);">
                    <div style="font-size: 40px; color: var(--color-primary); margin-bottom: 20px;"><i class="fa-solid fa-magnifying-glass"></i></div>
                    <h3 style="margin-bottom: 12px;">1. Pilih Alat</h3>
                    <p style="color: var(--text-muted); font-size: 14px;">Cari dan pilih perlengkapan outdoor berkualitas di katalog online kami.</p>
                </div>
                <div class="glass" style="padding: 40px 30px; border-radius: var(--radius-md);">
                    <div style="font-size: 40px; color: var(--color-secondary); margin-bottom: 20px;"><i class="fa-regular fa-calendar-check"></i></div>
                    <h3 style="margin-bottom: 12px;">2. Booking Tanggal</h3>
                    <p style="color: var(--text-muted); font-size: 14px;">Tentukan durasi sewa, lakukan verifikasi data pribadi (KTP), dan bayar deposit.</p>
                </div>
                <div class="glass" style="padding: 40px 30px; border-radius: var(--radius-md);">
                    <div style="font-size: 40px; color: var(--color-primary); margin-bottom: 20px;"><i class="fa-solid fa-truck-ramp-box"></i></div>
                    <h3 style="margin-bottom: 12px;">3. Ambil & Petualang</h3>
                    <p style="color: var(--text-muted); font-size: 14px;">Ambil di gudang terdekat atau dikirim, nikmati alam bebas, lalu kembalikan.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
