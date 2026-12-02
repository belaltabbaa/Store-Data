@extends('layouts.app')
@section('title', 'استعادة كلمة المرور')
@section('content')
<div class="auth-shell panel"><h1>نسيت كلمة المرور؟</h1><p class="muted">تواصل مع مدير النظام وزوّده باسم المستخدم. يستطيع المدير تعيين كلمة مرور جديدة لحسابك من صفحة الموظفين.</p><div class="auth-footer"><a href="{{ route('login') }}">العودة إلى تسجيل الدخول</a></div></div>
@endsection
