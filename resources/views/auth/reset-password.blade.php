@extends('layouts.app')
@section('title', 'تعيين كلمة مرور جديدة')
@section('content')
<div class="auth-shell panel"><h1>كلمة مرور جديدة</h1><form method="POST" action="{{ route('password.store') }}">@csrf<input type="hidden" name="token" value="{{ $request->route('token') }}">
<div class="field"><label for="email">البريد الإلكتروني</label><input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username"></div>
<div class="field"><label for="password">كلمة المرور الجديدة</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
<div class="field"><label for="password_confirmation">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
<div class="field"><button class="btn btn-primary" type="submit">حفظ كلمة المرور</button></div></form></div>
@endsection
