@extends('layouts.app')

@section('title', 'إنشاء حساب جديد')

@section('content')
<style>
    .register-wrapper {
        max-width: 520px;
        margin: 40px auto;
        background-color: #023634;
        padding: 35px;
        border-radius: 15px;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
        border: 1px solid #0b5c55;
    }

    .register-wrapper h3 {
        text-align: center;
        color: #ffd369;
        margin-bottom: 25px;
        font-weight: bold;
    }

    label {
        color: #ffd369;
        font-weight: 600;
    }

    input[type="text"],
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

    .login-link {
        color: #ffd369;
        font-weight: bold;
        text-decoration: none;
    }

    .login-link:hover {
        color: #ffdf7e;
    }

    .error-text {
        color: #ffaaaa;
        font-size: 14px;
    }
</style>

<div class="register-wrapper">
    <h3>📝 إنشاء حساب جديد</h3>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- الاسم -->
        <div class="mb-3">
            <label for="name">الاسم الكامل</label>
            <input id="name" type="text" name="name" class="form-control" value="{{ old('name') }}" required autofocus placeholder="أدخل اسمك الكامل">
            @error('name')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- البريد الإلكتروني -->
        <div class="mb-3">
            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required placeholder="example@email.com">
            @error('email')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- كلمة المرور -->
        <div class="mb-3">
            <label for="password">كلمة المرور</label>
            <input id="password" type="password" name="password" class="form-control" required placeholder="••••••••">
            @error('password')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- تأكيد كلمة المرور -->
        <div class="mb-3">
            <label for="password_confirmation">تأكيد كلمة المرور</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required placeholder="أعد كتابة كلمة المرور">
            @error('password_confirmation')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <!-- زر التسجيل -->
        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="{{ route('login') }}" class="link-muted">هل لديك حساب بالفعل؟</a>
            <button type="submit" class="btn-gold">إنشاء الحساب</button>
        </div>
    </form>
</div>
@endsection
