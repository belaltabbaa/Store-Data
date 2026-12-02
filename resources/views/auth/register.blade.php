@extends('layouts.app')
@section('title', 'إنشاء حساب موظف')
@section('content')
<div class="auth-shell panel"><div class="eyebrow">حساب جديد</div><h1>إنشاء حساب موظف</h1><p class="muted">استخدم اسمك الكامل ليظهر على العائديات التي تسجّلها.</p>
<form method="POST" action="{{ route('register') }}">@csrf
    <div class="field"><label for="name">الاسم الكامل</label><input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autofocus autocomplete="name"></div>
    <div class="field"><label for="username">اسم المستخدم</label><input id="username" type="text" name="username" value="{{ old('username') }}" minlength="3" maxlength="64" placeholder="مثال: ahmad" required autocomplete="username"><div class="help">3 أحرف على الأقل، بدون مسافات. يمكن استخدام العربية أو الإنكليزية والأرقام.</div></div>
    <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"><div class="help">8 أحرف على الأقل.</div></div>
    <div class="field"><label for="password_confirmation">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>
    <div class="field"><button class="btn btn-primary" type="submit">إنشاء الحساب</button></div>
</form><div class="auth-footer">لديك حساب؟ <a href="{{ route('login') }}">تسجيل الدخول</a></div></div>
@endsection
