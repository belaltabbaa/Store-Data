@extends('layouts.app')
@section('title', 'انتهت صلاحية الجلسة')
@section('content')
<section class="auth-shell panel"><div class="eyebrow">419</div><h1>انتهت صلاحية الجلسة</h1><p class="muted">افتح البرنامج مجدداً وسجّل الدخول للمتابعة.</p><a class="btn btn-primary" href="{{ route('home') }}">متابعة</a></section>
@endsection
