@extends('layouts.app')

@section('title', 'تسجيل الدخول')

@section('content')
<style>
    .login-wrapper {
        max-width: 480px;
        margin: 40px auto;
        background-color: #023634;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
        border: 1px solid #0b5c55;
    }

    .login-wrapper h3 {
        text-align: center;
        color: #ffd369;
        margin-bottom: 25px;
        font-weight: bold;
    }

    label {
        color: #ffd369;
        font-weight: 600;
    }

    input[type="email"],
    input[type="password"] {
        background-color: #02514D !important;
        color: #ffffff !important;
        border: 1px solid #ffd369 !important;
        border-radius: 8px;
        padding: 10px;
    }

    input::placeholder {
        color: #ddd;
    }

    .btn-gold {
        background-color: #ffd369;
        color: #013432;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        transition: 0.3s;
    }

    .btn-gold:hover {
        background-color: #ffdf7e;
        transform: scale(1.03);
    }

    .link-muted {
        color: #ccc;
        font-size: 14px;
    }

    .link-muted:hover {
        color: #fff;
    }

    .register-link {
        color: #ffd369;
        font-weight: bold;
        text-decoration: none;
    }

    .register-link:hover {
        color: #ffdf7e;
    }

    .checkbox-label {
        color: #ddd;
    }

    .error-text {
        color: #ffaaaa;
        font-size: 14px;
    }
</style>

<div class="login-wrapper">
    <h3>🔐 تسجيل الدخول إلى النظام</h3>

    @if (session('status'))
        <div class="alert alert-success text-center">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- البريد الإلكتروني -->
        <div class="mb-3">
            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                class="form-control" required autofocus autocomplete="username"
                placeholder="example@email.com">
            @error('email')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- كلمة المرور -->
        <div class="mb-3">
            <label for="password">كلمة المرور</label>
            <input id="password" type="password" name="password"
                class="form-control" required autocomplete="current-password"
                placeholder="••••••••">
            @error('password')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- تذكرني -->
        <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="remember" name="remember">
            <label class="form-check-label checkbox-label" for="remember">تذكرني</label>
        </div>

        <!-- الأزرار -->
        <div class="d-flex justify-content-between align-items-center mt-4">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="link-muted">هل نسيت كلمة المرور؟</a>
            @endif

            <button type="submit" class="btn-gold">تسجيل الدخول</button>
        </div>

        <!-- رابط التسجيل -->
        <div class="text-center mt-4">
            <span>ليس لديك حساب؟</span>
            <a href="{{ route('register') }}" class="register-link">إنشاء حساب جديد</a>
        </div>
    </form>
</div>
@endsection
