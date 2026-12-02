@extends('layouts.app')
@section('title', 'تأكيد كلمة المرور')
@section('content')
<div class="auth-shell panel"><h1>تأكيد كلمة المرور</h1><p class="muted">أدخل كلمة المرور للمتابعة.</p><form method="POST" action="{{ route('password.confirm') }}">@csrf<div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required autocomplete="current-password"></div><div class="field"><button class="btn btn-primary" type="submit">تأكيد</button></div></form></div>
@endsection
