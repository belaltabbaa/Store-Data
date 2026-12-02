@extends('layouts.app')
@section('title', 'تأكيد البريد الإلكتروني')
@section('content')
<div class="auth-shell panel">
    <h1>تأكيد البريد الإلكتروني</h1>
    @if(config('mail.default') === 'log')
        <p class="muted">إرسال البريد غير مفعّل في النسخة المحلية. يمكنك متابعة العمل من الصفحة الرئيسية.</p>
    @else
        <p class="muted">اضغط رابط التأكيد الذي وصلك على البريد الإلكتروني، أو اطلب إرسال رابط جديد.</p>
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary" type="submit">إعادة إرسال رابط التأكيد</button></form>
    @endif
    <div class="auth-footer"><a href="{{ route('home') }}">متابعة العمل</a></div>
</div>
@endsection
