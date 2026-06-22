@extends('layouts.app')

@section('title', 'Masuk Ke Akun - CampRent Pro')

@section('content')
<div class="container">
    <div class="auth-container glass">
        <h2 class="auth-title">Selamat Datang Kembali</h2>
        <p class="auth-subtitle">Masuk ke akun Anda untuk menyewa perlengkapan camping premium.</p>

        @if($errors->any())
            <div class="alert alert-danger" style="padding: 12px; font-size: 13px; margin-bottom: 20px;">
                <ul style="margin-left: 20px; list-style-type: disc;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required value="{{ old('email') }}">
            </div>

            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 12px;"><i class="fa-solid fa-right-to-bracket"></i> Masuk Sekarang</button>
        </form>

        <div style="text-align: center; margin-top: 24px; font-size: 13px; color: var(--text-muted);">
            Belum punya akun? <a href="{{ route('register') }}" style="color: var(--color-primary); font-weight: 600;">Daftar di sini</a>
        </div>
        
        <!-- Showcase login accounts -->
        <div class="glass" style="margin-top: 30px; padding: 15px; border-radius: var(--radius-sm); font-size: 12px; border-color: rgba(6, 182, 212, 0.2);">
            <div style="font-weight: 700; color: var(--color-secondary); margin-bottom: 8px;"><i class="fa-solid fa-circle-info"></i> Akun Demo untuk Pengujian:</div>
            <div style="color: var(--text-muted); line-height: 1.5;">
                <strong>Pelanggan:</strong> ahmad@email.com / password<br>
                <strong>Super Admin:</strong> admin@camprent.id / password
            </div>
        </div>
    </div>
</div>
@endsection
