@extends('layouts.app')
@section('title', 'جميع العائديات')
@section('content')
<div class="page-heading"><div><div class="eyebrow">إدارة السجلات</div><h1>جميع العائديات</h1><p class="muted">تابع تسجيل المركبات وإنجاز الطلبات بحسب الموظف والتاريخ.</p></div><a class="btn btn-primary" href="{{ route('details.create') }}">+ إضافة عائدية</a></div>
<div class="stats"><div class="stat highlight"><span>عائديات اليوم</span><strong>{{ $dailyCount }}</strong><span>{{ $dailyDate }}</span></div><div class="stat"><span>نتائج البحث الحالي</span><strong>{{ $filteredCount }}</strong><span>عائدية</span></div><div class="stat"><span>الموظفون المسجّلون</span><strong>{{ $users->count() }}</strong><a href="{{ route('reports.daily') }}">عرض التقارير ←</a></div></div>
@include('details._filters', ['filterRoute' => route('details.index')])
<div class="list-toolbar"><span class="help">التصدير يشمل جميع نتائج البحث، وليس الصفحة الحالية فقط.</span><a class="btn btn-secondary btn-small" href="{{ route('details.export', request()->except('page')) }}"><x-icon name="backup" />تصدير النتائج Excel</a></div>
@include('details._table', ['tableTitle' => 'سجل العائديات', 'isAdmin' => true])
@endsection
