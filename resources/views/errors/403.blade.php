@extends('layouts.app')
@section('title', 'غير مسموح')
@section('content')<section class="auth-shell panel"><div class="eyebrow">403</div><h1>لا تملك صلاحية الوصول</h1><p class="muted">هذه الصفحة مخصّصة لمدير النظام.</p><a class="btn btn-primary" href="{{ route('home') }}">العودة إلى الصفحة الرئيسية</a></section>@endsection
