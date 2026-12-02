@extends('layouts.app')
@section('title', 'إضافة عائدية')
@section('content')
<div class="page-heading"><div><div class="eyebrow">تسجيل المركبات</div><h1>إضافة عائدية جديدة</h1><p class="muted">سجّل تفاصيل الطلب، وسيُحفظ باسمك وتاريخ اليوم تلقائياً.</p></div><a class="btn btn-secondary" href="{{ route('details.my') }}">عرض عائدياتي ←</a></div>
<div class="record-layout">
    <section class="panel"><div class="panel-title"><h2>بيانات العائدية</h2><span class="pill">طلب جديد</span></div>
        <form method="POST" action="{{ route('details.store') }}">@csrf @include('details._form')
            <div class="form-footer"><span class="help">الحقول المعلّمة بـ * مطلوبة</span><button class="btn btn-primary" type="submit">حفظ العائدية</button></div>
        </form>
    </section>
    <aside class="aside-panel"><h2>معلومات التسجيل</h2><div><span class="help">الموظف المسؤول</span><strong>{{ auth()->user()->name }}</strong><span class="pill">{{ auth()->user()->role === 'admin' ? 'مدير النظام' : 'موظف التسجيل' }}</span></div><div class="aside-item"><strong>{{ now()->format('Y/m/d') }}</strong><span>تاريخ تسجيل العائدية</span></div><div class="aside-item"><strong>سجل مرتبط باسمك</strong><span>تظل بيانات الموظف الأصلي محفوظة عند تعديل العائدية لاحقاً.</span></div></aside>
</div>
@endsection
