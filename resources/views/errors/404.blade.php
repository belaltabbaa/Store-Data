@extends('layouts.app')
@section('title', 'الصفحة غير موجودة')
@section('content')
<section class="auth-shell panel"><div class="eyebrow">404</div><h1>الصفحة غير موجودة</h1><p class="muted">قد تكون العائدية مؤرشفة، أو الرابط غير صحيح.</p><a class="btn btn-primary" href="{{ route('home') }}">العودة إلى البرنامج</a></section>
@endsection
