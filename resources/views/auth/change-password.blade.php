@extends('layouts.app')
@section('title', 'تغيير كلمة المرور')
@section('content')
<div class="auth-shell panel"><h1>تغيير كلمة المرور</h1><p class="muted">اختر كلمة مرور جديدة لحماية حسابك.</p>
@if($errors->updatePassword->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->updatePassword->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('password.update') }}">@csrf @method('PUT')
<div class="field"><label for="current_password">كلمة المرور الحالية</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
<div class="field"><label for="password">كلمة المرور الجديدة</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
<div class="field"><label for="password_confirmation">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
<div class="field"><button class="btn btn-primary" type="submit">تحديث كلمة المرور</button></div></form></div>
@endsection
