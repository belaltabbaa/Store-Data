@extends('layouts.app')
@section('title', 'أرشيف العائديات')
@section('content')
<div class="page-heading"><div><div class="eyebrow">حماية السجلات</div><h1>أرشيف العائديات</h1><p class="muted">السجلات المؤرشفة لا تدخل في الإحصائيات والتقارير. استعد أي سجل عند الحاجة.</p></div><a class="btn btn-secondary" href="{{ route('details.index') }}">العودة إلى السجل</a></div>
@include('details._filters', ['filterRoute' => route('details.archive')])
@include('details._table', ['tableTitle' => 'العائديات المؤرشفة', 'isAdmin' => true, 'archived' => true])
@endsection
