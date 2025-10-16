@extends('layouts.app')

@section('title', 'استعادة كلمة المرور')

@section('content')
<style>
    .forgot-wrapper {
        max-width: 520px;
        margin: 50px auto;
        background-color: #023634;
        padding: 35px;
        border-radius: 15px;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
        border: 1px solid #0b5c55;
    }

    .forgot-wrapper h3 {
        text-align: center;
        color: #ffd369;
        margin-bottom: 20px;
        font-weight: bold;
    }

    .forgot-wrapper p {
        color: #f6f2d4;
        text-align: center;
        margin-bottom: 25px;
    }

    label {
        color: #ffd369;
        font-weight: 600;
    }

    input[type="email"] {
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

    .success-message {
        background-color: #28a745;
        color: #fff;
        padding: 12px;
        border-radius: 8px;
        text-align: center;
        margin-bottom: 15px;
    }

    .error-text {
        color: #ffaaaa;
        font-size: 14px;
    }
</style>

<div class="forgot-wrapper">
    <h3>🔑 استعادة كلمة المرور</h3>
    <p>لا مشكلة! فقط أدخل بريدك الإلكتروني وسنرسل لك رابطًا لإعادة تعيين كلمة المرور.</p>

    @if (session('status'))
        <div class="success-message">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="example@email.com">
            @error('email')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn-gold">📧 إرسال رابط إعادة التعيين</button>
        </div>
    </form>
</div>
@endsection
