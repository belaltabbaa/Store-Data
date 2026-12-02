@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="login-layout">
    <section class="login-intro">
        <div class="login-emblem"><x-icon name="car" /></div>
        <div class="eyebrow">مساحة عمل فريق التسجيل</div>
        <h1>إدارة عائديات المركبات،<br>بكل وضوح.</h1>
        <p>سجّل الطلبات، تابع إنجازها، وارجع إلى تفاصيل كل معاملة عند الحاجة.</p>
        <div class="login-feature"><x-icon name="records" /><div><strong>سجل منظّم</strong><small>بحث باللوحة والمرجع والجهة والتاريخ</small></div></div>
        <div class="login-feature"><x-icon name="users" /><div><strong>مسؤولية واضحة</strong><small>كل عائدية باسم الموظف الذي سجّلها</small></div></div>
        <div class="login-feature"><x-icon name="chart" /><div><strong>متابعة مستمرة</strong><small>تقارير، سجل تغييرات، ونسخ احتياطي</small></div></div>
    </section>
    <section class="auth-shell panel login-form-panel">
        <div class="eyebrow">أهلاً بعودتك</div><h2>تسجيل الدخول</h2><p class="muted">أدخل بيانات حسابك للمتابعة إلى مساحة العمل.</p>
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="field"><label for="username">اسم المستخدم</label><input id="username" type="text" name="username" value="{{ old('username') }}" placeholder="مثال: ahmad" maxlength="64" required autofocus autocomplete="username"></div>
            <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
            <div class="auth-options"><label class="checkbox"><input type="checkbox" name="remember" @checked(old('remember'))>تذكرني</label><a href="{{ route('password.request') }}">نسيت كلمة المرور؟</a></div>
            <button class="btn btn-primary" type="submit">تسجيل الدخول <x-icon name="arrow" /></button>
        </form>
        @if(config('auth.allow_registration'))
            <div class="auth-footer">موظف جديد؟ <a href="{{ route('register') }}">إنشاء حساب موظف</a></div>
        @else
            <div class="auth-footer">للحصول على حساب، تواصل مع مدير النظام.</div>
        @endif
    </section>
</div>
@endsection
