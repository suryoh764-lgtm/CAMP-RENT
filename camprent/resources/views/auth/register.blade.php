@extends('layouts.app')

@section('title', 'Daftar Akun Baru - CampRent Pro')

@section('content')
<div class="container">
    <div class="auth-container glass" style="max-width: 550px;">
        <h2 class="auth-title">Daftar Akun Baru</h2>
        <p class="auth-subtitle">Bergabunglah dan sewa peralatan camping premium dengan jaminan termurah.</p>

        @if($errors->any())
            <div class="alert alert-danger" style="padding: 12px; font-size: 13px; margin-bottom: 20px;">
                <ul style="margin-left: 20px; list-style-type: disc;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Nama Anda" required value="{{ old('name') }}">
            </div>

            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required value="{{ old('email') }}">
            </div>

            <div class="form-group">
                <label for="phone">Nomor Telepon (WA)</label>
                <input type="text" id="phone" name="phone" class="form-control" placeholder="0812XXXXXXXX" required value="{{ old('phone') }}">
            </div>

            <div class="form-group">
                <label for="city">Kota Tempat Tinggal</label>
                <input type="text" id="city" name="city" class="form-control" placeholder="Kota" value="{{ old('city') }}">
            </div>

            <div class="form-group">
                <label for="address">Alamat Lengkap</label>
                <textarea id="address" name="address" class="form-control" rows="2" placeholder="Alamat lengkap sesuai KTP">{{ old('address') }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 Karakter" required>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Ulangi Kata Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Min. 6 Karakter" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 12px;"><i class="fa-solid fa-user-plus"></i> Daftar Akun Baru</button>
        </form>

        <div style="text-align: center; margin-top: 24px; font-size: 13px; color: var(--text-muted);">
            Sudah punya akun? <a href="{{ route('login') }}" style="color: var(--color-primary); font-weight: 600;">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
