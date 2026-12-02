@extends('layouts.app')
@section('title', 'تفاصيل العائدية')
@section('content')
<div class="page-heading"><div><div class="eyebrow">تفاصيل السجل</div><h1>العائدية #{{ $detail->id }}</h1><p class="muted">{{ $detail->sender }} @if($detail->reference_number) · مرجع {{ $detail->reference_number }} @endif</p></div><div class="actions"><a class="btn btn-secondary" href="{{ route('details.index') }}">رجوع للسجل</a><button class="btn btn-secondary" type="button" data-print><x-icon name="print" />طباعة</button><a class="btn btn-primary" href="{{ route('details.edit', $detail) }}">تعديل العائدية</a></div></div>
<section class="panel"><div class="print-heading">نظام العائديات · بطاقة عائدية رقم {{ $detail->id }}</div><dl class="detail-grid">
    @foreach(['sender' => 'الجهة المرسلة', 'reference_number' => 'الرقم المرجعي للمعاملة', 'request_type' => 'نوع العائدية', 'plate_number' => 'رقم اللوحة / الهيكل', 'category' => 'التصنيف'] as $key => $label)
        <div class="detail-item"><dt>{{ $label }}</dt><dd>{{ $detail->$key ?: '—' }}</dd></div>
    @endforeach
    <div class="detail-item"><dt>الموظف الذي سجّل العائدية</dt><dd>{{ $detail->user?->name ?? 'غير محدد' }}</dd></div>
    <div class="detail-item"><dt>تاريخ العائدية</dt><dd>{{ $detail->date->format('Y/m/d') }}</dd></div>
    <div class="detail-item"><dt>الحالة</dt><dd>@include('details._status')</dd></div>
    <div class="detail-item"><dt>آخر تعديل بواسطة</dt><dd>{{ $detail->updatedBy?->name ?? 'لم تُعدّل' }} @if($detail->updated_by)<span class="help">· {{ $detail->updated_at->format('Y/m/d H:i') }}</span>@endif</dd></div>
    <div class="detail-item"><dt>وقت التسجيل</dt><dd>{{ $detail->created_at->format('Y/m/d H:i') }}</dd></div>
    <div class="detail-item detail-wide"><dt>ملاحظات</dt><dd class="preserve-lines">{{ $detail->notes ?: 'لا توجد ملاحظات' }}</dd></div>
</dl></section>
<section class="panel no-print"><div class="panel-title"><h2>سجل التغييرات</h2><span class="pill">{{ $detail->activities->count() }} نشاط</span></div>@include('activities._timeline', ['items' => $detail->activities, 'showChanges' => true])</section>
@endsection
