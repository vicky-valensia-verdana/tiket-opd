@extends('layouts.app')

@section('title', 'Masuk | Tiket OPD')

@section('content')
    <section class="auth-card" aria-labelledby="login-title">
        <div class="eyebrow">Layanan Pengaduan</div>
        <h1 id="login-title">Masuk ke akun Anda</h1>
        <p class="muted">Gunakan akun operator atau akun OPD yang telah terdaftar.</p>

        <form class="form-stack" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="form-field">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus
                    @class(['input-error' => $errors->has('email')])
                >
                @error('email')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-field">
                <label for="password">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    @class(['input-error' => $errors->has('password')])
                >
                @error('password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <button class="button button-primary button-full" type="submit">Masuk</button>
        </form>
    </section>
@endsection
