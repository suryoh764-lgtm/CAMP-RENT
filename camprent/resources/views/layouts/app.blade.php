<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CampRent Pro - Penyewaan Alat Camping Premium')</title>
    
    <!-- Meta SEO -->
    <meta name="description" content="Sewa alat camping premium di CampRent Pro. Kami menyediakan tenda, sleeping bag, kompor, dan aksesoris outdoor berkualitas tinggi dengan harga terjangkau.">
    <meta name="keywords" content="sewa alat camping, camprent, rental tenda, alat outdoor, camping premium">
    
    <!-- Font & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @yield('styles')
</head>
<body>

    <!-- Header / Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="{{ route('home') }}" class="logo">
                <i class="fa-solid fa-campground"></i> CampRent Pro
            </a>
            
            <ul class="nav-links">
                <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a></li>
                <li><a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'active' : '' }}">Katalog Alat</a></li>
                
                @auth
                    <li><a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a></li>
                    @if(auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.*') ? 'active' : '' }}"><span style="color: var(--color-secondary);"><i class="fa-solid fa-user-shield"></i> Admin Panel</span></a></li>
                    @endif
                @endauth
            </ul>
            
            <div class="nav-auth">
                @auth
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <span style="font-size: 14px; font-weight: 600;"><i class="fa-regular fa-user"></i> {{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Keluar</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-right-to-bracket"></i> Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Daftar</a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main style="flex-grow: 1;">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <a href="{{ route('home') }}" class="logo">
                        <i class="fa-solid fa-campground"></i> CampRent Pro
                    </a>
                    <p>Penyedia persewaan peralatan outdoor dan camping premium terbaik di Indonesia. Jelajahi alam dengan perlengkapan berkualitas tinggi dari kami.</p>
                </div>
                <div class="footer-links">
                    <h4>Pintasan</h4>
                    <ul>
                        <li><a href="{{ route('home') }}">Beranda</a></li>
                        <li><a href="{{ route('catalog.index') }}">Katalog Alat</a></li>
                        <li><a href="{{ route('login') }}">Masuk / Daftar</a></li>
                    </ul>
                </div>
                <div class="footer-links">
                    <h4>Kategori Populer</h4>
                    <ul>
                        <li><a href="{{ route('catalog.index', ['category' => 1]) }}">Tenda Dome</a></li>
                        <li><a href="{{ route('catalog.index', ['category' => 2]) }}">Sleeping Bag</a></li>
                        <li><a href="{{ route('catalog.index', ['category' => 3]) }}">Kompor Portable</a></li>
                    </ul>
                </div>
                <div class="footer-links">
                    <h4>Hubungi Kami</h4>
                    <p style="font-size: 14px; color: var(--text-muted); margin-top: 8px;">
                        <i class="fa-solid fa-phone"></i> +62 811-1111-1111<br>
                        <i class="fa-solid fa-envelope"></i> info@camprent.id<br>
                        <i class="fa-solid fa-location-dot"></i> Bandar Lampung, Indonesia
                    </p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} CampRent Pro. Hak Cipta Dilindungi.</p>
                <div style="display: flex; gap: 16px; font-size: 18px;">
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                </div>
            </div>
        </div>
    </footer>

    @yield('scripts')
</body>
</html>
